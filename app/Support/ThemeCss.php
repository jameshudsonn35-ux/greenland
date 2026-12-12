<?php

namespace App\Support;

class ThemeCss
{
    private const HEX = '/^#(?:[0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})$/i';

    /** CSS variable => settings key stem (without _dark). Names match the HTML prototype. */
    private const MAP = [
        '--primary' => 'primary', '--primary-hover' => 'primary_hover', '--primary-soft' => 'primary_soft',
        '--secondary' => 'secondary', '--accent' => 'accent', '--success' => 'success', '--warning' => 'warning',
        '--danger' => 'danger', '--info' => 'info', '--background' => 'background', '--surface' => 'surface',
        '--surface-2' => 'surface_alt', '--text' => 'text', '--muted' => 'muted', '--border' => 'border',
    ];

    /** Output for a <style> tag: :root{...} and .dark{...} */
    public static function render(): string
    {
        return ':root{'.self::block('theme.%s_color').'}'
            .'.dark{'.self::block('theme.%s_color_dark').'}';
    }

    public static function color(string $key, string $fallback): string
    {
        $value = setting_public($key, $fallback);

        return is_string($value) && preg_match(self::HEX, $value) === 1
            ? $value
            : $fallback;
    }

    private static function block(string $keyPattern): string
    {
        $css = '';
        foreach (self::MAP as $var => $stem) {
            $value = setting_public(sprintf($keyPattern, $stem));
            if (is_string($value) && preg_match(self::HEX, $value) === 1) {
                $css .= "{$var}:{$value};";
            }
        }

        return $css;
    }
}
