<?php

declare(strict_types=1);

namespace App\Libraries;

use RuntimeException;

/**
 * Validates outbound HTTP(S) URLs against Server-Side Request Forgery (SSRF)
 * by enforcing allowed schemes, optional host allow-lists, and blocking
 * private, loopback, link-local, CGNAT, and cloud-metadata IP ranges.
 */
final class SafeUrlValidator
{
    /**
     * @param list<string> $allowedHosts Optional exact hostnames or '*.example.com' suffixes.
     */
    public static function assertSafeOutboundUrl(string $url, array $allowedHosts = [], bool $requireHttps = true): string
    {
        $url = trim($url);
        if ($url === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new RuntimeException('Invalid outbound URL.');
        }

        $parts = parse_url($url);
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            throw new RuntimeException('Outbound URL must contain a valid scheme and host.');
        }

        $scheme = strtolower((string) $parts['scheme']);
        $allowedSchemes = $requireHttps ? ['https'] : ['https', 'http'];
        if (! in_array($scheme, $allowedSchemes, true)) {
            throw new RuntimeException('Disallowed outbound URL scheme.');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new RuntimeException('Embedded credentials are not permitted in outbound URLs.');
        }

        $host = strtolower(trim((string) $parts['host'], '[]'));
        if ($host === '' || $host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            throw new RuntimeException('Loopback and internal hostnames are blocked.');
        }

        if ($allowedHosts !== [] && ! self::matchesHostAllowList($host, $allowedHosts)) {
            throw new RuntimeException('Outbound URL host is not on the approved allow-list.');
        }

        $resolvedIps = self::resolveHostIps($host);
        if ($resolvedIps === []) {
            throw new RuntimeException('Outbound URL hostname could not be resolved.');
        }

        foreach ($resolvedIps as $ip) {
            if (! self::isPublicIp($ip)) {
                throw new RuntimeException('Outbound URL resolves to a restricted internal or private IP address.');
            }
        }

        return $url;
    }

    public static function isPublicIp(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }

        // Explicitly block IPv4 CGNAT (100.64.0.0/10) and link-local / cloud metadata (169.254.0.0/16)
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            $long = ip2long($ip);
            if ($long === false) {
                return false;
            }
            if (($long & ip2long('255.192.0.0')) === ip2long('100.64.0.0')) {
                return false;
            }
            if (($long & ip2long('255.255.0.0')) === ip2long('169.254.0.0')) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param list<string> $allowedHosts
     */
    private static function matchesHostAllowList(string $host, array $allowedHosts): bool
    {
        foreach ($allowedHosts as $pattern) {
            $pattern = strtolower(trim($pattern));
            if ($pattern === '') {
                continue;
            }
            if (str_starts_with($pattern, '*.')) {
                $suffix = substr($pattern, 1); // '.example.com'
                if (str_ends_with($host, $suffix) && $host !== ltrim($suffix, '.')) {
                    return true;
                }
            } elseif ($host === $pattern) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private static function resolveHostIps(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return [$host];
        }

        $ips = [];
        $records = @dns_get_record($host, DNS_A + DNS_AAAA);
        if (is_array($records)) {
            foreach ($records as $record) {
                if (! empty($record['ip']) && is_string($record['ip'])) {
                    $ips[] = $record['ip'];
                }
                if (! empty($record['ipv6']) && is_string($record['ipv6'])) {
                    $ips[] = $record['ipv6'];
                }
            }
        }

        if ($ips === []) {
            $ipv4s = @gethostbynamel($host);
            if (is_array($ipv4s)) {
                $ips = array_merge($ips, $ipv4s);
            }
        }

        return array_values(array_unique($ips));
    }
}
