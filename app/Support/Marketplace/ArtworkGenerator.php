<?php

namespace App\Support\Marketplace;

/** Deterministic abstract SVG artwork for category and demo images. Real photos replace these through the admin. */
final class ArtworkGenerator
{
    /** @param list<string> $palette three hex colours */
    public static function svg(string $seed, array $palette, int $width = 640, int $height = 480): string
    {
        [$a, $b, $c] = array_pad(array_map(self::color(...), $palette), 3, '#16a34a');

        $n = fn (int $i, int $min, int $max): int => $min + (crc32($seed.'|'.$i) % ($max - $min + 1));

        $shapes = '';

        for ($i = 0; $i < 5; $i++) {
            $shapes .= sprintf(
                '<circle cx="%d" cy="%d" r="%d" fill="#fff" fill-opacity="%s"/>',
                $n($i * 3, 0, $width),
                $n($i * 3 + 1, 0, $height),
                $n($i * 3 + 2, (int) ($height * 0.12), (int) ($height * 0.38)),
                number_format(0.07 + ($i % 3) * 0.05, 2, '.', ''),
            );
        }

        $shapes .= sprintf(
            '<rect x="%d" y="%d" width="%d" height="%d" rx="%d" fill="%s" fill-opacity="0.35" transform="rotate(%d %d %d)"/>',
            $n(20, (int) ($width * 0.1), (int) ($width * 0.6)),
            $n(21, (int) ($height * 0.1), (int) ($height * 0.5)),
            (int) ($width * 0.28),
            (int) ($height * 0.34),
            (int) ($height * 0.06),
            $c,
            $n(22, -25, 25),
            (int) ($width / 2),
            (int) ($height / 2),
        );

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %1$d %2$d" width="%1$d" height="%2$d" role="img" aria-hidden="true">'
            .'<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="%3$s"/><stop offset="1" stop-color="%4$s"/></linearGradient>'
            .'<pattern id="d" width="24" height="24" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1.2" fill="#fff" fill-opacity="0.18"/></pattern></defs>'
            .'<rect width="%1$d" height="%2$d" fill="url(#g)"/><rect width="%1$d" height="%2$d" fill="url(#d)"/>%5$s</svg>',
            $width,
            $height,
            $a,
            $b,
            $shapes,
        );
    }

    private static function color(string $hex): string
    {
        return preg_match('/^#[0-9a-fA-F]{6}$/', $hex) === 1 ? $hex : '#16a34a';
    }
}