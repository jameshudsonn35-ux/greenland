@props([
    'verification',
    'skipAction' => 'skipVerification',
])

<section class="relative isolate overflow-hidden rounded-[2rem] bg-gradient-to-br from-primary-deep via-primary to-primary-hover text-white shadow-soft" aria-labelledby="kyc-preview-title">
        <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
            <div class="absolute -right-20 -top-32 size-96 rounded-full bg-white/10 blur-3xl"></div>
            <div class="absolute -bottom-48 left-1/3 size-96 rounded-full bg-black/10 blur-3xl"></div>
            <div class="absolute inset-0 text-white/15 [background-image:radial-gradient(currentColor_1px,transparent_1px)] [background-size:22px_22px] [mask-image:radial-gradient(ellipse_75%_80%_at_50%_50%,black,transparent)]"></div>
        </div>

        <div class="relative grid items-center gap-8 px-5 py-7 sm:px-8 sm:py-9 lg:grid-cols-[minmax(0,1fr)_16rem] lg:gap-10 lg:px-10 lg:py-12">
            <div class="max-w-2xl">
                <span class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-3 py-1.5 text-xs font-bold text-white">
                    <flux:icon.shield-check class="size-4" />
                    {{ __('Seller onboarding') }}
                </span>
                <h2 id="kyc-preview-title" class="mt-5 text-balance text-3xl font-extrabold leading-tight tracking-tight sm:text-4xl">
                    {{ __($verification['title'] ?? __('Verify your identity')) }}
                </h2>
                <p class="mt-4 max-w-2xl text-sm leading-relaxed text-white/85 sm:text-base">
                    {{ __($verification['description'] ?? '') }}
                </p>

                <div class="mt-7 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ route('merchant.kyc') }}" wire:navigate
                       class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-extrabold text-primary-deep shadow-sm transition hover:-translate-y-0.5 hover:bg-white/90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/70">
                        {{ __('Start business verification') }}
                        <flux:icon.arrow-right class="size-4" />
                    </a>

                    <button type="button" wire:click="{{ $skipAction }}" wire:loading.attr="disabled" wire:target="{{ $skipAction }}"
                            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-white/30 bg-white/10 px-5 py-3 text-sm font-bold text-white transition hover:bg-white/15 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/70 disabled:cursor-wait disabled:opacity-60">
                        <span wire:loading.remove wire:target="{{ $skipAction }}">
                            {{ __('Skip for now and open dashboard') }}
                        </span>
                        <span wire:loading wire:target="{{ $skipAction }}" class="inline-flex items-center gap-2">
                            <span class="size-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                            {{ __('Opening dashboard...') }}
                        </span>
                    </button>
                </div>
            </div>

            <div class="relative hidden justify-center lg:grid" aria-hidden="true">
                <div class="relative grid size-52 place-items-center rounded-full border border-white/20 bg-white/5">
                    <span class="absolute inset-5 rounded-full border border-white/15"></span>
                    <span class="absolute inset-10 rounded-full border border-white/10"></span>
                    <span class="grid size-24 place-items-center rounded-[2rem] border border-white/20 bg-white/10 shadow-2xl backdrop-blur-sm">
                        <flux:icon.shield-check class="size-12" />
                    </span>
                </div>
            </div>
        </div>
    </section>
