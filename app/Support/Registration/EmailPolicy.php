<?php

namespace App\Support\Registration;

use App\Models\RegistrationBlock;
use Illuminate\Support\Facades\Cache;

final class EmailPolicy
{
    public static function normalize(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    /** Alias-proof form: drops "+tag"; for Gmail also drops dots and merges googlemail.com. */
    public static function canonical(string $email): string
    {
        $email = self::normalize($email);
        $at = strrpos($email, '@');
        if ($at === false) {
            return $email;
        }

        $local = substr($email, 0, $at);
        $domain = substr($email, $at + 1);

        $base = explode('+', $local, 2)[0];
        if ($base !== '') {
            $local = $base;
        }

        if (in_array($domain, ['gmail.com', 'googlemail.com'], true)) {
            $local = str_replace('.', '', $local);
            $domain = 'gmail.com';
        }

        return $local . '@' . $domain;
    }

    public static function domain(string $email): string
    {
        $at = strrpos($email, '@');

        return $at === false ? '' : strtolower(substr($email, $at + 1));
    }

    /** True if the domain, or any parent domain (a.b.example.com -> b.example.com -> example.com), is blocked. */
    public static function isBlockedDomain(string $domain): bool
    {
        $parts = explode('.', strtolower($domain));
        $candidates = [];
        for ($i = 0; $i < count($parts) - 1; $i++) {
            $candidates[] = implode('.', array_slice($parts, $i));
        }

        if ($candidates === []) {
            return false;
        }

        return RegistrationBlock::query()->active()
            ->where('kind', 'email_domain')->whereIn('value', $candidates)->exists();
    }

    /** Does the domain have a mail server (MX), or at least an address record? Skipped in local/testing. */
    public static function canReceiveMail(string $domain): bool
    {
        if (app()->environment(['local', 'testing'])) {
            return true;
        }

        return Cache::remember('registration.mx.' . $domain, 3600, function () use ($domain) {
            $host = rtrim($domain, '.') . '.';

            return checkdnsrr($host, 'MX') || checkdnsrr($host, 'A') || checkdnsrr($host, 'AAAA');
        });
    }
}