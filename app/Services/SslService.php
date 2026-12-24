<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\Target;
use Illuminate\Support\Facades\Log;

class SslService
{
    public function check(Target $target): ?Certificate
    {
        // Работаем только с https-целями
        if (!str_starts_with($target->url, 'https://')) {
            return null;
        }

        $host = parse_url($target->url, PHP_URL_HOST);
        $port = parse_url($target->url, PHP_URL_PORT) ?: 443;

        try {
            $context = stream_context_create([
                'ssl' => [
                    'capture_peer_cert' => true,
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                    'allow_self_signed' => false,
                ],
            ]);

            $client = @stream_socket_client(
                "ssl://{$host}:{$port}",
                $errno,
                $errstr,
                10,
                STREAM_CLIENT_CONNECT,
                $context,
            );

            if (!$client) {
                Log::warning('SSL connect failed', [
                    'host' => $host,
                    'errno' => $errno,
                    'errstr' => $errstr,
                ]);
                return null;
            }

            $params = stream_context_get_params($client);
            fclose($client);

            if (empty($params['options']['ssl']['peer_certificate'])) {
                return null;
            }

            $cert = openssl_x509_parse($params['options']['ssl']['peer_certificate']);
            if (!$cert) {
                return null;
            }

            $validFrom = date('Y-m-d', $cert['validFrom_time_t']);
            $validTo = date('Y-m-d', $cert['validTo_time_t']);
            $daysLeft = max(0, (int) ceil(($cert['validTo_time_t'] - time()) / 86400));

            $certificate = Certificate::create([
                'target_id' => $target->id,
                'issuer' => $cert['issuer']['CN'] ?? $cert['issuer']['O'] ?? 'unknown',
                'subject' => $cert['subject']['CN'] ?? 'unknown',
                'fingerprint' => $cert['hash'] ?? sha1((string) $cert['serialNumber']),
                'valid_from' => $validFrom,
                'valid_to' => $validTo,
                'days_left' => $daysLeft,
                'checked_at' => now(),
            ]);

            // Алерт, если осталось меньше 30 дней
            if ($daysLeft < 30) {
                app(AlertService::class)->createSslAlert($target, $daysLeft);
            }

            Log::info('SSL checked', [
                'target_id' => $target->id,
                'days_left' => $daysLeft,
            ]);

            return $certificate;
        } catch (\Throwable $e) {
            Log::error('SSL check error', [
                'target_id' => $target->id,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }
}