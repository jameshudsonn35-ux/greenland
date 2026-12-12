<?php

namespace App\Services\Captcha;

use App\Models\ProviderCapability;
use App\Services\Captcha\Contracts\CaptchaProvider;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Builds the bot-protection provider chain from the DATABASE (default first, then priority),
 * falling back to config('captcha.order') if the providers table has no bot_protection rows yet.
 */
class CaptchaRegistry
{
    /** @var Collection<int, CaptchaProvider>|null */
    private ?Collection $chain = null;

    /** @return Collection<int, CaptchaProvider> */
    public function chain(): Collection
    {
        if ($this->chain !== null) {
            return $this->chain;
        }

        $slugs = null;

        try {
            $capabilities = ProviderCapability::query()->with('provider')
                ->where('capability', 'bot_protection')->where('country_code', '*')
                ->orderByDesc('is_default')->orderBy('priority')->get();

            if ($capabilities->isNotEmpty()) {
                $slugs = $capabilities
                    ->filter(fn ($c) => $c->is_enabled && $c->provider && $c->provider->isUsable())
                    ->map(fn ($c) => $c->provider->slug)->values()->all();
            }
        } catch (Throwable) {
            // Database not ready (fresh install, tests): use the config order.
        }

        $slugs ??= (array) config('captcha.order', []);

        return $this->chain = collect($slugs)
            ->map(function (string $slug) {
                $class = config("captcha.adapters.{$slug}");

                return $class ? new $class((array) config("captcha.providers.{$slug}", [])) : null;
            })
            ->filter()->values();
    }

    /** The provider whose widget this page load will show. */
    public function active(): ?CaptchaProvider
    {
        return $this->chain()->first(fn (CaptchaProvider $p) => $p->isConfigured());
    }

    public function find(string $slug): ?CaptchaProvider
    {
        return $this->chain()->first(fn (CaptchaProvider $p) => $p->slug() === $slug);
    }

    /** No provider configured AND we are in an environment allowed to skip (local/testing). */
    public function bypassed(): bool
    {
        return $this->active() === null && app()->environment((array) config('captcha.bypass_environments', []));
    }
}