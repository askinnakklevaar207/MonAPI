<?php

namespace App\Services;

use App\Models\SchemaDrift;
use App\Models\SchemaSnapshot;
use App\Models\Target;
use Illuminate\Support\Facades\Log;

class SchemaService
{
    /**
     * Извлекает JSON-схему из ответа (упрощённо: набор путей + типы).
     */
    public function extractSchema(mixed $data, string $prefix = ''): array
    {
        if (is_array($data)) {
            // Если это список — берём схему первого элемента
            if (array_is_list($data) && !empty($data)) {
                return $this->extractSchema($data[0], $prefix);
            }
            $schema = [];
            foreach ($data as $key => $value) {
                $path = $prefix ? "{$prefix}.{$key}" : (string) $key;
                $schema[$path] = $this->inferType($value);
                if (is_array($value)) {
                    $schema = array_merge($schema, $this->extractSchema($value, $path));
                }
            }
            return $schema;
        }

        return [$prefix => $this->inferType($data)];
    }

    private function inferType(mixed $value): string
    {
        if ($value === null) return 'null';
        if (is_bool($value)) return 'boolean';
        if (is_int($value)) return 'integer';
        if (is_float($value)) return 'float';
        if (is_string($value)) return 'string';
        if (is_array($value)) {
            return array_is_list($value) ? 'array' : 'object';
        }
        return 'unknown';
    }

    /**
     * Вычисляет SHA-хэш схемы.
     */
    public function hashSchema(array $schema): string
    {
        ksort($schema);
        return sha1(json_encode($schema, JSON_THROW_ON_ERROR));
    }

    /**
     * Сравнивает текущую схему с последним снимком и фиксирует дрейф.
     */
    public function detectDrift(Target $target, mixed $responseData): ?SchemaDrift
    {
        if (!is_array($responseData)) {
            return null;
        }

        $newSchema = $this->extractSchema($responseData);
        $newHash = $this->hashSchema($newSchema);

        $lastSnapshot = SchemaSnapshot::where('target_id', $target->id)
            ->latest('detected_at')
            ->first();

        // Если это первый снимок — просто сохраняем
        if (!$lastSnapshot) {
            SchemaSnapshot::create([
                'target_id' => $target->id,
                'schema_json' => $newSchema,
                'hash' => $newHash,
                'detected_at' => now(),
            ]);
            Log::info('First schema snapshot', ['target_id' => $target->id]);
            return null;
        }

        // Если схема не изменилась — пропускаем
        if ($lastSnapshot->hash === $newHash) {
            return null;
        }

        // Фиксируем дрейф
        $newSnapshot = SchemaSnapshot::create([
            'target_id' => $target->id,
            'schema_json' => $newSchema,
            'hash' => $newHash,
            'detected_at' => now(),
        ]);

        $diff = $this->computeDiff($lastSnapshot->schema_json, $newSchema);
        $severity = $this->assessSeverity($diff);

        $drift = SchemaDrift::create([
            'target_id' => $target->id,
            'old_snapshot_id' => $lastSnapshot->id,
            'new_snapshot_id' => $newSnapshot->id,
            'diff_json' => $diff,
            'severity' => $severity,
            'detected_at' => now(),
        ]);

        Log::warning('Schema drift detected', [
            'target_id' => $target->id,
            'drift_id' => $drift->id,
            'severity' => $severity,
        ]);

        return $drift;
    }

    /**
     * Вычисляет diff между двумя схемами.
     */
    private function computeDiff(array $old, array $new): array
    {
        $added = array_diff_key($new, $old);
        $removed = array_diff_key($old, $new);
        $changed = [];

        foreach (array_intersect_key($new, $old) as $path => $newType) {
            if ($old[$path] !== $newType) {
                $changed[$path] = [
                    'old' => $old[$path],
                    'new' => $newType,
                ];
            }
        }

        return [
            'added' => $added,
            'removed' => $removed,
            'changed' => $changed,
        ];
    }

    /**
     * Оценивает критичность дрейфа.
     */
    private function assessSeverity(array $diff): string
    {
        if (!empty($diff['removed'])) {
            return 'critical'; // удалённые поля — ломают клиентов
        }
        if (!empty($diff['changed'])) {
            return 'warning';  // изменённые типы — потенциально ломают
        }
        if (!empty($diff['added'])) {
            return 'info';     // новые поля — обычно безопасно
        }
        return 'info';
    }
}