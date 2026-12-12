<?php

namespace App\Support\P2p;

use Illuminate\Support\Facades\Storage;

/**
 * Stores coin and network logos on the public disk.
 * Uses the real CC0 SVG from database/seeders/data/crypto-icons when present, otherwise a generated placeholder.
 * A placeholder is replaced by the real icon later, but a stored real icon is never overwritten.
 */
final class CryptoIconStore
{
    private const MARKER = '<!-- greenland-placeholder -->';

    public function __construct(private ?string $sourceDir = null, private ?string $disk = null) {}

    /** @return array{path: string, real: bool} */
    public function ensure(string $folder, string $slug, string $label, string $color): array
    {
        $slug = strtolower((string) preg_replace('/[^a-z0-9-]/i', '', $slug)) ?: 'coin';
        $path = "p2p/{$folder}/{$slug}.svg";
        $disk = Storage::disk($this->disk ?? (string) config('p2p.icon_disk', 'public'));

        $source = ($this->sourceDir ?? database_path('seeders/data/crypto-icons')).DIRECTORY_SEPARATOR.$slug.'.svg';
        $real = is_file($source) ? (string) file_get_contents($source) : null;
        $hasReal = $real !== null && self::isSafe($real);
        $existing = $disk->exists($path) ? (string) $disk->get($path) : null;

        if ($existing === null || str_contains($existing, self::MARKER)) {
            $disk->put($path, $hasReal ? $real : self::placeholder($label, $color));
        }

        return ['path' => $path, 'real' => ! str_contains((string) $disk->get($path), self::MARKER)];
    }

    public static function placeholder(string $label, string $color): string
    {
        $color = preg_match('/^#[0-9a-fA-F]{6}$/', $color) === 1 ? $color : '#16a34a';
        $text = match (mb_strtoupper($label)) {
            'USDT' => '₮',
            'USDC' => '$',
            'BTC' => '₿',
            'ETH', 'ERC20' => '◆',
            'BNB', 'BEP20' => '◇',
            'TRX', 'TRC20' => '△',
            'SOL' => '≋',
            'LTC' => 'Ł',
            'DOGE' => 'Ð',
            'POL', 'MATIC', 'POLYGON' => '⬡',
            'BASE' => 'B',
            default => mb_strtoupper(mb_substr($label, 0, 2)),
        };
        $size = mb_strlen($text) <= 2 ? 52 : 40;

        return self::MARKER."\n".'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 128" width="128" height="128" role="img">'
            .'<circle cx="64" cy="64" r="64" fill="'.$color.'"/>'
            .'<text x="64" y="64" fill="#fff" font-family="Arial,Helvetica,sans-serif" font-size="'.$size.'" font-weight="700" text-anchor="middle" dominant-baseline="central">'
            .htmlspecialchars($text, ENT_QUOTES | ENT_XML1).'</text></svg>';
    }

    /** Files come from your repo, but they are rendered in the browser, so keep the checks strict. */
    public static function isSafe(string $svg): bool
    {
        return strlen($svg) > 50
            && strlen($svg) <= 200_000
            && preg_match('/<svg\b/i', $svg) === 1
            && preg_match('/<script|<foreignObject|\son[a-z]+\s*=|javascript:|<!ENTITY/i', $svg) !== 1;
    }
}
