<?php

namespace App\Support\Boost;

/** Best-effort guess of platform and service type from a provider's names. A human reviews every result before selling. */
final class ServiceClassifier
{
    private const PLATFORMS = [
        'instagram' => '/\b(instagram|insta|ig)\b/i',
        'tiktok' => '/\btik\s?tok\b/i',
        'youtube' => '/\b(youtube|yt)\b/i',
        'facebook' => '/\b(facebook|fb)\b/i',
        'x' => '/\b(twitter|x\.com|tweets?)\b|(?<![a-z0-9])x(?![a-z0-9])/i',
        'telegram' => '/\b(telegram|tg)\b/i',
        'linkedin' => '/\blinkedin\b/i',
        'snapchat' => '/\b(snapchat|snap)\b/i',
        'pinterest' => '/\bpinterest\b/i',
        'twitch' => '/\btwitch\b/i',
    ];

    private const TYPES = [
        ['/story\s*views?|stories/i', 'story_views'],
        ['/live\s*(stream)?\s*(views?|viewers?|watchers?)/i', 'live_stream_viewers'],
        ['/watch\s*(time|hours?)/i', 'watch_time'],
        ['/subscribers?|members?/i', 'subscribers'],
        ['/followers?|fans?/i', 'followers'],
        ['/comments?/i', 'comments'],
        ['/shares?|reposts?|retweets?/i', 'shares'],
        ['/saves?|bookmarks?/i', 'saves'],
        ['/likes?|reactions?|hearts?/i', 'likes'],
        ['/views?|impressions?|reach|plays?/i', 'views'],
    ];

    /** @param list<string> $known platform codes that exist in your database */
    public static function platform(string $category, string $name, array $known): ?string
    {
        foreach ([$category, $name] as $text) {
            $best = null;
            $position = PHP_INT_MAX;

            foreach (self::PLATFORMS as $code => $pattern) {
                if (in_array($code, $known, true) && preg_match($pattern, $text, $m, PREG_OFFSET_CAPTURE) === 1 && $m[0][1] < $position) {
                    $best = $code;
                    $position = $m[0][1];
                }
            }

            if ($best !== null) {
                return $best;
            }
        }

        return null;
    }

    public static function type(string $name, string $category): string
    {
        foreach ([$name, $category] as $text) {
            foreach (self::TYPES as [$pattern, $value]) {
                if (preg_match($pattern, $text) === 1) {
                    return $value;
                }
            }
        }

        return 'other';
    }
}