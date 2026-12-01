<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Prepares IP addresses for storage according to security.authentication_log.ip_mode.
 */
final class IpAddress
{
    public static function forStorage(?string $ip, ?string $mode = null): ?string
    {
        $mode ??= (string) config('security.authentication_log.ip_mode');

        return match ($mode) {
            'full' => $ip,
            'anonymized' => self::anonymize($ip),
            default => null,
        };
    }

    /**
     * IPv4: zero the last octet (192.168.1.77 → 192.168.1.0).
     * IPv6: keep the first 48 bits (2001:db8:abcd:12::1 → 2001:db8:abcd::).
     */
    public static function anonymize(?string $ip): ?string
    {
        if ($ip === null) {
            return null;
        }

        $packed = @inet_pton($ip);

        if ($packed === false) {
            return null;
        }

        $mask = strlen($packed) === 4
            ? "\xFF\xFF\xFF\x00"
            : str_repeat("\xFF", 6).str_repeat("\x00", 10);

        $result = inet_ntop($packed & $mask);

        return $result === false ? null : $result;
    }
}
