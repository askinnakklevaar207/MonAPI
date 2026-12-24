<?php

namespace App\Services;

use App\Exceptions\SsrfException;
use Illuminate\Support\Facades\Log;

class SsrfGuard
{
    private const ALLOWED_SCHEMES = ['http', 'https'];

    private const BLOCKED_NETWORKS = [
        '10.0.0.0/8',
        '172.16.0.0/12',
        '192.168.0.0/16',
        '127.0.0.0/8',
        '169.254.0.0/16',   // link-local + AWS metadata
        '0.0.0.0/8',
        '100.64.0.0/10',    // CGNAT
        '192.0.0.0/24',
        '192.0.2.0/24',
        '198.18.0.0/15',
        '198.51.100.0/24',
        '203.0.113.0/24',
        '224.0.0.0/4',      // multicast
        '240.0.0.0/4',      // reserved
        '::1/128',
        'fc00::/7',
        'fe80::/10',
        'ff00::/8',
    ];

    public function validate(string $url): void
    {
        $parsed = parse_url($url);

        if (!$parsed || empty($parsed['scheme']) || empty($parsed['host'])) {
            throw new SsrfException("Некорректный URL: {$url}");
        }

        if (!in_array(strtolower($parsed['scheme']), self::ALLOWED_SCHEMES, true)) {
            throw new SsrfException("Недопустимая схема: {$parsed['scheme']}");
        }

        $host = $parsed['host'];

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $this->assertSafeIp($host);
            return;
        }

        $ips = $this->resolveHost($host);

        if (empty($ips)) {
            throw new SsrfException("Не удалось разрешить хост: {$host}");
        }

        foreach ($ips as $ip) {
            $this->assertSafeIp($ip);
        }
    }

    private function assertSafeIp(string $ip): void
    {
        foreach (self::BLOCKED_NETWORKS as $cidr) {
            if ($this->ipInCidr($ip, $cidr)) {
                Log::warning('SSRF blocked', ['ip' => $ip, 'cidr' => $cidr]);
                throw new SsrfException("IP {$ip} в запрещённом диапазоне {$cidr}");
            }
        }
    }

    private function resolveHost(string $host): array
    {
        $ips = [];

        $v4 = @gethostbynamel($host);
        if ($v4) {
            $ips = array_merge($ips, $v4);
        }

        if (function_exists('dns_get_record')) {
            $aaaa = @dns_get_record($host, DNS_AAAA);
            if ($aaaa) {
                foreach ($aaaa as $record) {
                    if (!empty($record['ipv6'])) {
                        $ips[] = $record['ipv6'];
                    }
                }
            }
        }

        return array_unique($ips);
    }

    private function ipInCidr(string $ip, string $cidr): bool
    {
        [$subnet, $bits] = explode('/', $cidr);
        $bits = (int) $bits;

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
            && filter_var($subnet, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $ipLong = ip2long($ip);
            $subnetLong = ip2long($subnet);
            $mask = -1 << (32 - $bits);
            return ($ipLong & $mask) === ($subnetLong & $mask);
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $ipBin = inet_pton($ip);
            $subBin = inet_pton($subnet);
            if ($ipBin === false || $subBin === false) {
                return false;
            }
            $maskBytes = intdiv($bits, 8);
            $maskBits = $bits % 8;
            $mask = str_repeat("\xff", $maskBytes);
            if ($maskBits > 0) {
                $mask .= chr(0xff << (8 - $maskBits));
            }
            $mask = str_pad($mask, 16, "\x00");
            return ($ipBin & $mask) === ($subBin & $mask);
        }

        return false;
    }
}
