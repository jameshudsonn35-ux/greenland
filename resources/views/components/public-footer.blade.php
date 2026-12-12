<footer class="relative mt-24 bg-surface text-muted" aria-labelledby="footer-heading">
    <h2 id="footer-heading" class="sr-only">{{ __('Site footer') }}</h2>

    <div class="pointer-events-none absolute inset-x-0 bottom-full text-surface" aria-hidden="true">
        <svg viewBox="0 0 1440 96" preserveAspectRatio="none" class="block h-12 w-full sm:h-20 lg:h-24">
            <path class="fill-primary/10" d="M0 54C180 96 360 6 600 38s420 58 640 12c80-17 140-30 200-26v72H0z" />
            <path class="fill-current" d="M0 70c200 34 380-24 620-6s440 40 820-4v36H0z" />
        </svg>
    </div>

    <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
        <div class="absolute -left-32 top-24 size-[28rem] rounded-full bg-primary/10 blur-3xl"></div>
        <div class="absolute -right-40 bottom-0 size-[32rem] rounded-full bg-primary/10 blur-3xl"></div>
        <div class="absolute inset-0 text-txt/10 [background-image:radial-gradient(currentColor_1px,transparent_1px)] [background-size:22px_22px] [mask-image:radial-gradient(ellipse_70%_55%_at_50%_0%,black,transparent)]"></div>
    </div>

    <div class="relative mx-auto max-w-[1280px] px-4 sm:px-8">
        <div class="grid gap-10 pb-10 pt-20 sm:pt-24 lg:grid-cols-12 lg:gap-12">
            <div class="lg:col-span-4">
                <x-app-logo :href="$homeUrl" size="md" class="text-txt" />

                @if (filled($about))
                    <p class="mt-4 max-w-sm text-sm leading-relaxed">
                        {{ $about }}
                    </p>
                @endif

                @if ($socials->isNotEmpty())
                    <ul class="mt-6 flex flex-wrap gap-2" aria-label="{{ __('Social links') }}">
                        @foreach ($socials as $social)
                            <li>
                                <a href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ __($social['label']) }} ({{ __('opens in a new tab') }})"
                                   class="group grid size-10 place-items-center rounded-xl border border-line bg-surface/80 text-muted backdrop-blur transition hover:-translate-y-0.5 hover:border-primary/40 hover:bg-primary/5 hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                                    <x-dynamic-component :component="'lucide-'.$social['icon']" class="size-4" aria-hidden="true" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="grid grid-cols-1 gap-x-8 divide-y divide-line sm:grid-cols-2 sm:divide-y-0 sm:gap-y-8 lg:col-span-8 lg:grid-cols-4">
                @foreach ($footerColumns as $column)
                    <div x-data="{ open: false }" class="py-3 sm:py-0">
                        <h3>
                            <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-controls="footer-col-{{ $loop->index }}"
                                    class="flex min-h-11 w-full items-center justify-between rounded-lg text-left text-xs font-bold uppercase tracking-wider text-txt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 sm:pointer-events-none sm:min-h-0">
                                <span class="inline-flex items-center gap-2">
                                    <span class="hidden size-1.5 rounded-full bg-primary sm:inline-block" aria-hidden="true"></span>
                                    {{ $column['label'] }}
                                </span>
                                <x-lucide-chevron-down class="size-4 text-muted transition-transform sm:hidden" ::class="open && 'rotate-180'" aria-hidden="true" />
                            </button>
                        </h3>
                        <ul id="footer-col-{{ $loop->index }}" x-show="open" x-cloak class="space-y-3 pb-2 pt-3 sm:!block sm:pb-0 sm:pt-4">
                            @foreach ($column['items'] as $item)
                                @php($url = (string) ($item['url'] ?? ''))
                                @if ($url !== '')
                                    @php($href = str_starts_with($url, '/') ? url($url) : $url)
                                    <li>
                                        <a href="{{ $href }}" @if (str_starts_with($url, '/')) wire:navigate @endif
                                           @if (! empty($item['target'])) target="{{ $item['target'] }}" @endif
                                           @if (! empty($item['rel'])) rel="{{ $item['rel'] }}" @endif
                                           class="text-sm transition-colors hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                                            {{ $item['label'] }}
                                        </a>
                                    </li>
                                @endif
                                @foreach ((array) ($item['children'] ?? []) as $child)
                                    @php($childUrl = (string) ($child['url'] ?? ''))
                                    @if ($childUrl !== '')
                                        @php($childHref = str_starts_with($childUrl, '/') ? url($childUrl) : $childUrl)
                                        <li class="pl-3">
                                            <a href="{{ $childHref }}" @if (str_starts_with($childUrl, '/')) wire:navigate @endif
                                               @if (! empty($child['target'])) target="{{ $child['target'] }}" @endif
                                               @if (! empty($child['rel'])) rel="{{ $child['rel'] }}" @endif
                                               class="text-[13px] text-muted transition-colors hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                                                {{ $child['label'] }}
                                            </a>
                                        </li>
                                    @endif
                                @endforeach
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="border-t border-line py-6">
            @if ($legalPolicies->isNotEmpty())
                <ul class="mb-5 flex flex-wrap items-center gap-x-5 gap-y-2">
                    @foreach ($legalPolicies as $policy)
                        <li>
                            <a href="{{ saferoute('legal.show', $policy->slug) }}" wire:navigate class="rounded text-xs font-medium transition-colors hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                                {{ $policy->footer_label }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif

            <div class="flex flex-col gap-4 bg-background/50 p-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-col gap-2 sm:gap-1">
                    <p class="text-xs">{{ $copyright }}</p>
                    <p class="max-w-xl text-[11.5px] leading-relaxed">
                        {{ $riskNotice }}
                        {{ __('By using :site you agree to our', ['site' => $siteName]) }}
                        <a href="{{ saferoute('legal.show', 'terms-of-service') }}" wire:navigate class="font-semibold text-primary hover:underline">{{ __('Terms') }}</a>
                        {{ __('and') }}
                        <a href="{{ saferoute('legal.show', 'privacy-notice') }}" wire:navigate class="font-semibold text-primary hover:underline">{{ __('Privacy Notice') }}</a>.
                    </p>
                </div>

                <button type="button" x-data
                        @click="window.scrollTo({ top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' })"
                        class="group inline-flex min-h-11 w-fit items-center gap-2 rounded-full border border-line bg-surface px-4 text-xs font-bold text-txt transition hover:border-primary/40 hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                    {{ __('Back to top') }}
                    <x-lucide-arrow-up class="size-3.5 transition-transform group-hover:-translate-y-0.5" aria-hidden="true" />
                </button>
            </div>
        </div>
    </div>

    <div class="pointer-events-none relative select-none overflow-hidden" aria-hidden="true">
        <p class="mx-auto max-w-[1280px] whitespace-nowrap bg-gradient-to-b from-primary/25 to-transparent bg-clip-text px-4 text-center text-[clamp(3.5rem,17vw,14rem)] font-extrabold leading-[0.85] tracking-tighter text-transparent sm:px-8">
            {{ $siteName }}
        </p>
    </div>
</footer>