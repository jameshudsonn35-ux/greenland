<?php

namespace App\View\Components;

use App\Models\Policy;
use App\Models\Setting;
use App\Support\SiteHead;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Component;

class PublicFooter extends Component
{
    public function render(): View
    {
        $publicSettings = Setting::publicValues();
        $siteName = app(SiteHead::class)->siteName();
        $about = $this->publicText($publicSettings, 'footer.about');
        $about = $about !== '' ? $about : $this->publicText($publicSettings, 'site.description');
        $riskNotice = $this->publicText($publicSettings, 'footer.risk_notice');

        $socials = collect([
            ['label' => 'Facebook', 'url' => $publicSettings['social.facebook'] ?? null, 'icon' => 'globe'],
            ['label' => 'Instagram', 'url' => $publicSettings['social.instagram'] ?? null, 'icon' => 'camera'],
            ['label' => 'X', 'url' => $publicSettings['social.x'] ?? null, 'icon' => 'at-sign'],
            ['label' => 'Telegram', 'url' => $publicSettings['social.telegram'] ?? null, 'icon' => 'send'],
            ['label' => 'YouTube', 'url' => $publicSettings['social.youtube'] ?? null, 'icon' => 'youtube'],
            ['label' => 'TikTok', 'url' => $publicSettings['social.tiktok'] ?? null, 'icon' => 'music-2'],
        ])->map(function (array $social): array {
            $social['url'] = $this->safeExternalUrl($social['url']);

            return $social;
        })->filter(fn (array $social): bool => $social['url'] !== null)->values();

        $copyrightTemplate = $this->publicText($publicSettings, 'site.footer_copyright');

        if ($copyrightTemplate === '') {
            $copyrightTemplate = '© {year} {site_name}. All rights reserved.';
        }

        return view('components.public-footer', [
            'about' => $about,
            'copyright' => strtr($copyrightTemplate, [
                '{year}' => (string) now()->year,
                '{site_name}' => $siteName,
            ]),
            'footerColumns' => (array) config('greenland.public_footer.columns', []),
            'homeUrl' => Route::has('home') ? route('home') : url('/'),
            'legalPolicies' => Policy::footer()->limit(8)->get(['id', 'slug', 'title', 'footer_label']),
            'riskNotice' => $riskNotice,
            'socials' => setting_bool('footer.show_social_links', true) ? $socials : collect(),
            'siteName' => $siteName,
        ]);
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function publicText(array $settings, string $key): string
    {
        $value = $settings[$key] ?? '';

        return is_string($value) ? trim($value) : '';
    }

    private function safeExternalUrl(mixed $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }

        $url = trim($url);
        $parts = parse_url($url);

        if (
            $parts === false
            || ! isset($parts['host'])
            || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || filter_var($url, FILTER_VALIDATE_URL) === false
        ) {
            return null;
        }

        return $url;
    }
}
