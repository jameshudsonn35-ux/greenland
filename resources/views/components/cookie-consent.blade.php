@props([
    'position' => 'bottom-left',
    'expiresInDays' => 365,
    'version' => 1,
])

@php
    $policyUrl = saferoute('legal.show', 'cookie-policy');
    $copy = config('greenland.cookie_consent');
    $siteName = setting('site.name', config('app.name', 'Greenland'));
@endphp

@if (setting_bool('cookie_notice_enabled', true))
    <div
        x-data="cookieConsent({
            version: {{ (int) $version }},
            expiresInDays: {{ max(1, (int) $expiresInDays) }},
        })"
        x-init="init()"
        x-show="visible"
        x-cloak
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-y-4"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-4"
        :aria-labelledby="expanded ? 'cookie-consent-settings-title' : 'cookie-banner-title'"
        :aria-describedby="expanded ? 'cookie-consent-settings-description' : 'cookie-banner-description'"
        @keydown.escape.stop
        role="dialog"
        aria-modal="false"
        class="fixed inset-x-4 bottom-4 z-[100] w-auto sm:inset-x-auto sm:bottom-6
            {{ $position === 'bottom-left' ? 'sm:left-6 sm:right-auto' : '' }}
            {{ $position === 'bottom-right' ? 'sm:right-6 sm:left-auto' : '' }}
            {{ $position === 'bottom-center' ? 'sm:left-1/2 sm:-translate-x-1/2' : '' }}
            sm:max-w-md"
    >
        <div class="overflow-hidden rounded-2xl border border-line bg-surface shadow-lift">
            <div x-show="! expanded" class="p-5">
                <div class="flex items-start gap-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-primary-soft text-primary">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-5-4 4 4 0 0 1-5-6Z" />
                            <circle cx="8.5" cy="9.5" r="1.15" fill="currentColor" stroke="none" />
                            <circle cx="7.5" cy="15.5" r="1.15" fill="currentColor" stroke="none" />
                            <circle cx="14.5" cy="13.5" r="1.15" fill="currentColor" stroke="none" />
                        </svg>
                    </span>

                    <div class="min-w-0">
                        <h2 id="cookie-banner-title" class="text-[14px] font-bold text-txt">
                            {{ __($copy['banner']['title']) }}
                        </h2>
                        <p id="cookie-banner-description" class="mt-1 text-[12.5px] leading-relaxed text-muted">
                            {{ __($copy['banner']['description'], ['site_name' => $siteName]) }}
                            <a href="{{ $policyUrl }}" class="font-semibold text-primary hover:underline">{{ __($copy['banner']['policy_link']) }}</a>.
                        </p>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        @click="rejectAll()"
                        class="inline-flex h-9 items-center rounded-xl border border-line bg-surface px-3.5 text-[12.5px] font-semibold text-muted transition-colors hover:bg-surface-2 hover:text-txt"
                    >
                        {{ __($copy['actions']['reject_all']) }}
                    </button>

                    <button
                        type="button"
                        @click="expanded = true"
                        class="inline-flex h-9 items-center rounded-xl border border-line bg-surface px-3.5 text-[12.5px] font-semibold text-txt transition-colors hover:bg-surface-2"
                    >
                        {{ __($copy['actions']['customize']) }}
                    </button>

                    <button
                        type="button"
                        @click="acceptAll()"
                        class="ml-auto inline-flex h-9 items-center rounded-xl bg-primary px-4 text-[12.5px] font-semibold text-white shadow-sm transition-colors hover:bg-primary-hover"
                    >
                        {{ __($copy['actions']['accept_all']) }}
                    </button>
                </div>
            </div>

            <div x-show="expanded" x-cloak class="max-h-[80vh] overflow-y-auto">
                <div class="flex items-start justify-between gap-3 border-b border-line p-5">
                    <div class="flex items-start gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-primary-soft text-primary">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-5-4 4 4 0 0 1-5-6Z" />
                                <circle cx="8.5" cy="9.5" r="1.15" fill="currentColor" stroke="none" />
                                <circle cx="7.5" cy="15.5" r="1.15" fill="currentColor" stroke="none" />
                                <circle cx="14.5" cy="13.5" r="1.15" fill="currentColor" stroke="none" />
                            </svg>
                        </span>

                        <div class="min-w-0">
                            <h2 id="cookie-consent-settings-title" class="text-[14px] font-bold text-txt">
                                {{ __($copy['customize']['title']) }}
                            </h2>
                            <p id="cookie-consent-settings-description" class="mt-0.5 text-[12px] leading-relaxed text-muted">
                                {{ __($copy['customize']['description']) }}
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="expanded = false"
                        class="-m-1 grid h-8 w-8 shrink-0 place-items-center rounded-lg text-muted transition-colors hover:bg-surface-2 hover:text-txt"
                        aria-label="{{ __($copy['customize']['close']) }}"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 6l12 12M18 6 6 18" />
                        </svg>
                    </button>
                </div>

                <div class="divide-y divide-line">
                    <div class="p-4">
                        <div class="flex items-start justify-between gap-4">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-[13px] font-semibold text-txt">{{ __($copy['categories']['necessary']['title']) }}</p>
                                    <span class="rounded-full bg-surface-2 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-muted">
                                        {{ __($copy['categories']['necessary']['badge']) }}
                                    </span>
                                </div>
                                <p class="mt-1 text-[12px] leading-relaxed text-muted">
                                    {{ __($copy['categories']['necessary']['description']) }}
                                </p>
                            </div>

                            <span class="mt-0.5 shrink-0 rounded-md bg-surface-2 px-2 py-1 text-[10.5px] font-bold text-muted">
                                {{ __($copy['categories']['necessary']['always_on']) }}
                            </span>
                        </div>
                    </div>

                    <div class="p-4">
                        <div class="flex items-start justify-between gap-4">
                            <div class="min-w-0 flex-1">
                                <p id="cookie-consent-preferences-label" class="text-[13px] font-semibold text-txt">
                                    {{ __($copy['categories']['preferences']['title']) }}
                                </p>
                                <p class="mt-1 text-[12px] leading-relaxed text-muted">
                                    {{ __($copy['categories']['preferences']['description']) }}
                                </p>
                            </div>

                            <button
                                type="button"
                                role="switch"
                                :aria-checked="preferences ? 'true' : 'false'"
                                aria-labelledby="cookie-consent-preferences-label"
                                @click="preferences = ! preferences"
                                :class="preferences ? 'bg-primary' : 'bg-line'"
                                class="relative mt-0.5 inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors duration-200"
                            >
                                <span :class="preferences ? 'translate-x-[22px]' : 'translate-x-0.5'" class="inline-block h-5 w-5 transform rounded-full bg-white shadow transition-transform duration-200"></span>
                            </button>
                        </div>
                    </div>

                    <div class="p-4">
                        <div class="flex items-start justify-between gap-4">
                            <div class="min-w-0 flex-1">
                                <p id="cookie-consent-analytics-label" class="text-[13px] font-semibold text-txt">
                                    {{ __($copy['categories']['analytics']['title']) }}
                                </p>
                                <p class="mt-1 text-[12px] leading-relaxed text-muted">
                                    {{ __($copy['categories']['analytics']['description']) }}
                                </p>
                            </div>

                            <button
                                type="button"
                                role="switch"
                                :aria-checked="analytics ? 'true' : 'false'"
                                aria-labelledby="cookie-consent-analytics-label"
                                @click="analytics = ! analytics"
                                :class="analytics ? 'bg-primary' : 'bg-line'"
                                class="relative mt-0.5 inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors duration-200"
                            >
                                <span :class="analytics ? 'translate-x-[22px]' : 'translate-x-0.5'" class="inline-block h-5 w-5 transform rounded-full bg-white shadow transition-transform duration-200"></span>
                            </button>
                        </div>
                    </div>

                    <div class="p-4">
                        <div class="flex items-start justify-between gap-4">
                            <div class="min-w-0 flex-1">
                                <p id="cookie-consent-marketing-label" class="text-[13px] font-semibold text-txt">
                                    {{ __($copy['categories']['marketing']['title']) }}
                                </p>
                                <p class="mt-1 text-[12px] leading-relaxed text-muted">
                                    {{ __($copy['categories']['marketing']['description']) }}
                                </p>
                            </div>

                            <button
                                type="button"
                                role="switch"
                                :aria-checked="marketing ? 'true' : 'false'"
                                aria-labelledby="cookie-consent-marketing-label"
                                @click="marketing = ! marketing"
                                :class="marketing ? 'bg-primary' : 'bg-line'"
                                class="relative mt-0.5 inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors duration-200"
                            >
                                <span :class="marketing ? 'translate-x-[22px]' : 'translate-x-0.5'" class="inline-block h-5 w-5 transform rounded-full bg-white shadow transition-transform duration-200"></span>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 border-t border-line bg-background/50 p-4">
                    <button
                        type="button"
                        @click="rejectAll()"
                        class="inline-flex h-9 items-center rounded-xl border border-line bg-surface px-3.5 text-[12.5px] font-semibold text-muted transition-colors hover:bg-surface-2 hover:text-txt"
                    >
                        {{ __($copy['actions']['reject_all']) }}
                    </button>

                    <button
                        type="button"
                        @click="acceptAll()"
                        class="inline-flex h-9 items-center rounded-xl border border-line bg-surface px-3.5 text-[12.5px] font-semibold text-txt transition-colors hover:bg-surface-2"
                    >
                        {{ __($copy['actions']['accept_all']) }}
                    </button>

                    <button
                        type="button"
                        @click="savePreferences()"
                        class="ml-auto inline-flex h-9 items-center rounded-xl bg-primary px-4 text-[12.5px] font-semibold text-white shadow-sm transition-colors hover:bg-primary-hover"
                    >
                        {{ __($copy['actions']['save_preferences']) }}
                    </button>
                </div>
            </div>
        </div>
    </div>
@pushOnce('scripts', 'cookie-consent')
    <script>
        function cookieConsent(config) {
            return {
                version: config.version,
                expiresInDays: config.expiresInDays,
                visible: false,
                expanded: false,
                preferences: false,
                analytics: false,
                marketing: false,

                init() {
                    const stored = this.read();

                    if (stored && stored.version === this.version && stored.expiresAt > Date.now()) {
                        this.preferences = Boolean(stored.preferences);
                        this.analytics = Boolean(stored.analytics);
                        this.marketing = Boolean(stored.marketing);
                        this.applyConsent();

                        return;
                    }

                    this.visible = true;
                    this.applyConsent();
                },

                read() {
                    try {
                        const raw = localStorage.getItem('greenland.cookie-consent');

                        if (raw) {
                            return JSON.parse(raw);
                        }
                    } catch {
                        // Use the cookie fallback when local storage is unavailable or invalid.
                    }

                    try {
                        const cookie = document.cookie
                            .split('; ')
                            .find((value) => value.startsWith('greenland_consent='));

                        return cookie ? JSON.parse(decodeURIComponent(cookie.slice('greenland_consent='.length))) : null;
                    } catch {
                        return null;
                    }
                },

                write(payload) {
                    const value = JSON.stringify(payload);

                    try {
                        localStorage.setItem('greenland.cookie-consent', value);

                        return;
                    } catch {
                        const secure = window.location.protocol === 'https:' ? ';Secure' : '';

                        document.cookie = 'greenland_consent=' + encodeURIComponent(value)
                            + ';Max-Age=' + (this.expiresInDays * 86400)
                            + ';Path=/;SameSite=Lax' + secure;
                    }
                },

                acceptAll() {
                    this.preferences = true;
                    this.analytics = true;
                    this.marketing = true;
                    this.commit();
                },

                rejectAll() {
                    this.preferences = false;
                    this.analytics = false;
                    this.marketing = false;
                    this.commit();
                },

                savePreferences() {
                    this.commit();
                },

                commit() {
                    this.write({
                        version: this.version,
                        essential: true,
                        preferences: this.preferences,
                        analytics: this.analytics,
                        marketing: this.marketing,
                        timestamp: new Date().toISOString(),
                        expiresAt: Date.now() + (this.expiresInDays * 86400000),
                    });

                    this.applyConsent();
                    this.visible = false;
                    this.expanded = false;
                },

                applyConsent() {
                    window.dispatchEvent(new CustomEvent('cookie-consent-changed', {
                        detail: {
                            essential: true,
                            preferences: this.preferences,
                            analytics: this.analytics,
                            marketing: this.marketing,
                        },
                    }));
                },
            };
        }
    </script>
@endPushOnce
@endif
