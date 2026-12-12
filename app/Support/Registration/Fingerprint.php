<?php

namespace App\Support\Registration;

/** Keyed hashes so abuse can be tracked without keeping raw identifiers in logs. */
final class Fingerprint
{
    public static function hash(string $value): string
    {
        return hash_hmac('sha256', mb_strtolower(trim($value)), (string) config('app.key'));
    }

    /** IPv4 -> /24, IPv6 -> /64 (as a string, to be hashed by the caller). */
    public static function subnet(string $ip): string
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return implode('.', array_slice(explode('.', $ip), 0, 3));
        }

        $packed = @inet_pton($ip);

        return $packed !== false ? substr(bin2hex($packed), 0, 16) : $ip;
    }
}