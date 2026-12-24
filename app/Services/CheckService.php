<?php

namespace App\Services;

use App\Models\Check;
use App\Models\Target;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class CheckService
{
    public function __construct(
        private readonly SsrfGuard $ssrfGuard,
        private readonly SchemaService $schemaService,
        private readonly AlertService $alertService,
    ) {}

    public function check(Target $target): Check
    {
        // 1. SSRF-валидация
        try {
            $this->ssrfGuard->validate($target->url);
        } catch (\App\Exceptions\SsrfException $e) {
            Log::error('SSRF blocked', [
                'target_id' => $target->id,
                'url' => $target->url,
                'error' => $e->getMessage(),
            ]);

            return Check::create([
                'target_id' => $target->id,
                'status' => 'down',
                'error_message' => 'SSRF: ' . $e->getMessage(),
                'checked_at' => now(),
            ]);
        }

        $start = microtime(true);

        try {
            $response = Http::timeout(10)
                ->withHeaders($target->headers ?? [])
                ->withOptions(['allow_redirects' => false])
                ->send($target->method, $target->url, [
                    'body' => $target->body ? json_encode($target->body) : null,
                ]);

            $latency = (microtime(true) - $start) * 1000;

            $check = Check::create([
                'target_id' => $target->id,
                'status' => $response->successful() ? 'up' : 'degraded',
                'http_code' => $response->status(),
                'latency_ms' => round($latency, 2),
                'response_hash' => $response->body() ? sha1($response->body()) : null,
                'checked_at' => now(),
            ]);

            // 2. Детекция дрейфа схемы (для успешных JSON-ответов)
            if ($response->successful() && is_array($response->json())) {
                $drift = $this->schemaService->detectDrift($target, $response->json());
                if ($drift) {
                    $this->alertService->createDriftAlert(
                        $target,
                        $drift->id,
                        $drift->severity,
                    );
                }
            }

            // 3. Алерт о высокой задержке
            if ($latency > 3000) {
                $this->alertService->createSlowAlert($target, $latency);
            }

            return $check;
        } catch (Throwable $e) {
            Log::error('Check failed', [
                'target_id' => $target->id,
                'error' => $e->getMessage(),
            ]);

            $check = Check::create([
                'target_id' => $target->id,
                'status' => 'down',
                'latency_ms' => round((microtime(true) - $start) * 1000, 2),
                'error_message' => $e->getMessage(),
                'checked_at' => now(),
            ]);

            $this->alertService->createDownAlert($target, [
                'error' => $e->getMessage(),
            ]);

            return $check;
        }
    }

    public function checkAllActive(): int
    {
        $count = 0;
        Target::where('is_active', true)->chunkById(50, function ($targets) use (&$count) {
            foreach ($targets as $target) {
                $this->check($target);
                $count++;
            }
        });
        return $count;
    }
}