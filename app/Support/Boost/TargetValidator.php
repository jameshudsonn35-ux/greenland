<?php

namespace App\Support\Boost;

use InvalidArgumentException;

/** Only https links on the selected platform's own hosts. No credentials, ports, IP addresses or home pages. */
final class TargetValidator
{
    /** @throws InvalidArgumentException with a message that is safe to show */
    public function link(string $input, string $platformCode): string
    {
        $input = trim($input);
        $bad = fn () => new InvalidArgumentException(__('Enter the full https link to your profile or post.'));

        if ($input === '' || mb_strlen($input) > 2048 || preg_match('/[\x00-\x20\x7F]/', $input) === 1) {
            throw $bad();
        }

        $parts = parse_url($input);

        if ($parts === false || strtolower((string) ($parts['scheme'] ?? '')) !== 'https' || ! isset($parts['host'])
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            throw $bad();
        }

        $host = strtolower(rtrim((string) $parts['host'], '.'));

        if (filter_var($host, FILTER_VALIDATE_IP) !== false || ! str_contains($host, '.') || preg_match('/^[a-z0-9.-]+$/', $host) !== 1) {
            throw $bad();
        }

        $allowed = false;

        foreach ((array) config("boost.hosts.{$platformCode}", []) as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                $allowed = true;
                break;
            }
        }

        if (! $allowed) {
            throw new InvalidArgumentException(__('That link is not from the selected platform.'));
        }

        $path = (string) ($parts['path'] ?? '');

        if (trim($path, '/') === '') {
            throw new InvalidArgumentException(__('Link to a specific profile or post, not the home page.'));
        }

        return 'https://'.$host.$path.(isset($parts['query']) && $parts['query'] !== '' ? '?'.$parts['query'] : '');
    }
}