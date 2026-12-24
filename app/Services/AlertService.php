<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\Incident;
use App\Models\Target;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;

class AlertService
{
    /**
     * Окно дедупликации в секундах (5 минут).
     */
    private const DEDUP_WINDOW = 300;

    /**
     * Создаёт алерт с дедупликацией.
     */
    public function createAlert(
        Target $target,
        string $type,
        string $severity,
        array $payload = [],
    ): ?Alert {
        $dedupKey = $this->buildDedupKey($target->id, $type);

        // Проверяем, не отправляли ли такой же алерт недавно
        if ($this->isDuplicate($dedupKey)) {
            Log::info('Alert deduplicated', ['dedup_key' => $dedupKey]);
            return null;
        }

        $alert = Alert::create([
            'target_id' => $target->id,
            'type' => $type,
            'severity' => $severity,
            'dedup_key' => $dedupKey,
            'payload' => $payload,
            'created_at' => now(),
        ]);

        // Помечаем в Redis, что алерт отправлен
        $this->markSent($dedupKey);

        // Если это "down" — создаём/обновляем инцидент
        if ($type === 'down') {
            $this->ensureIncident($target, $alert);
        }

        Log::info('Alert created', [
            'alert_id' => $alert->id,
            'type' => $type,
            'severity' => $severity,
        ]);

        return $alert;
    }

    /**
     * Создаёт алерт о падении цели.
     */
    public function createDownAlert(Target $target, array $context = []): ?Alert
    {
        return $this->createAlert(
            $target,
            'down',
            'critical',
            array_merge(['status' => 'down'], $context),
        );
    }

    /**
     * Создаёт алерт о дрейфе схемы.
     */
    public function createDriftAlert(Target $target, int $driftId, string $severity): ?Alert
    {
        return $this->createAlert(
            $target,
            'schema_drift',
            $severity,
            ['drift_id' => $driftId],
        );
    }

    /**
     * Создаёт алерт об истекающем SSL.
     */
    public function createSslAlert(Target $target, int $daysLeft): ?Alert
    {
        return $this->createAlert(
            $target,
            'ssl_expiring',
            $daysLeft < 7 ? 'critical' : 'warning',
            ['days_left' => $daysLeft],
        );
    }

    /**
     * Создаёт алерт о высокой задержке.
     */
    public function createSlowAlert(Target $target, float $latencyMs): ?Alert
    {
        return $this->createAlert(
            $target,
            'slow',
            $latencyMs > 5000 ? 'warning' : 'info',
            ['latency_ms' => $latencyMs],
        );
    }

    /**
     * Ключ дедупликации.
     */
    private function buildDedupKey(int $targetId, string $type): string
    {
        return sha1("alert:{$targetId}:{$type}");
    }

    /**
     * Проверяет, не дубликат ли это.
     */
    private function isDuplicate(string $dedupKey): bool
    {
        try {
            return (bool) Redis::exists($dedupKey);
        } catch (\Throwable $e) {
            // Если Redis недоступен — фоллбэк на БД
            return Alert::where('dedup_key', $dedupKey)
                ->where('created_at', '>=', now()->subSeconds(self::DEDUP_WINDOW))
                ->exists();
        }
    }

    /**
     * Помечает алерт как отправленный.
     */
    private function markSent(string $dedupKey): void
    {
        try {
            Redis::setex($dedupKey, self::DEDUP_WINDOW, '1');
        } catch (\Throwable $e) {
            Log::warning('Redis unavailable, dedup via DB only', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Создаёт инцидент, если его ещё нет для этой цели.
     */
    private function ensureIncident(Target $target, Alert $alert): Incident
    {
        $existing = Incident::where('status', '!=', 'resolved')
            ->whereHas('alerts', fn($q) => $q->where('target_id', $target->id))
            ->first();

        if ($existing) {
            $alert->update(['incident_id' => $existing->id]);
            return $existing;
        }

        $incident = Incident::create([
            'title' => "Target down: {$target->name}",
            'description' => "URL: {$target->url}\nAlert: {$alert->id}",
            'status' => 'open',
            'started_at' => now(),
        ]);

        $alert->update(['incident_id' => $incident->id]);

        return $incident;
    }
}