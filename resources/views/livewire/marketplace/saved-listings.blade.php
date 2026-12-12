<div class="space-y-7">
    <section class="relative isolate overflow-hidden rounded-3xl bg-linear-to-br from-[#0f3d2c] via-[#123c2d] to-[#0b241c] p-6 text-white shadow-soft sm:p-8">
        <div class="pointer-events-none absolute -right-20 -top-28 size-72 rounded-full bg-[radial-gradient(circle,rgba(239,68,68,0.22),transparent_68%)]"></div>
        <div class="pointer-events-none absolute -bottom-28 -left-20 size-64 rounded-full bg-[radial-gradient(circle,rgba(34,197,94,0.2),transparent_68%)]"></div>

        <div class="relative flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
            <div class="max-w-2xl">
                <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-[0.12em] text-white/85">
                    <flux:icon.heart variant="solid" class="size-3.5 text-red-400" />
                    {{ __('Your collection') }}
                </span>
                <h1 class="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl">{{ __('Saved services') }}</h1>
                <p class="mt-2 max-w-xl text-sm leading-relaxed text-white/70 sm:text-base">
                    {{ __('Keep the listings you love close by. Your saved items are private to your account.') }}
                </p>
            </div>

            <div class="flex items-center gap-3">
                <span class="grid size-12 shrink-0 place-items-center rounded-2xl border border-white/15 bg-white/10 text-red-400">
                    <flux:icon.heart variant="solid" class="size-5" />
                </span>
                <div>
                    <p class="text-2xl font-extrabold leading-none tabular-nums">{{ number_format($listings->total()) }}</p>
                    <p class="mt-1 text-xs font-semibold text-white/60">{{ trans_choice(':count saved listing|:count saved listings', $listings->total(), ['count' => number_format($listings->total())]) }}</p>
                </div>
            </div>
        </div>
    </section>

    <section class="space-y-5" aria-labelledby="saved-listings-heading">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 id="saved-listings-heading" class="text-lg font-extrabold tracking-tight text-txt">{{ __('Your saved listings') }}</h2>
                <p class="mt-1 text-sm text-muted">{{ __('Only listings that are currently available are shown.') }}</p>
            </div>
            @if ($listings->total() > 0)
                <span class="rounded-full border border-line bg-surface px-3 py-1.5 text-xs font-bold text-muted">
                    {{ __(':count total', ['count' => number_format($listings->total())]) }}
                </span>
            @endif
        </div>

        @if ($listings->isEmpty())
            <x-ui.empty-state
                icon="heart"
                :title="__('No saved listings yet')"
                :text="__('Tap the heart on any marketplace listing to save it here for later.')"
            >
                <x-slot:action>
                    <a href="{{ route('marketplace.index') }}" wire:navigate class="inline-flex h-11 items-center gap-2 rounded-xl bg-primary px-5 text-sm font-extrabold text-primary-foreground transition hover:bg-primary-hover">
                        <flux:icon.magnifying-glass class="size-4" />
                        {{ __('Explore marketplace') }}
                    </a>
                </x-slot:action>
            </x-ui.empty-state>
        @else
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4" wire:loading.class="opacity-60" wire:target="gotoPage,nextPage,previousPage">
                @foreach ($listings as $listing)
                    <x-marketplace.listing-card
                        :listing="$listing"
                        :favorite-product-ids="$favoriteProductIds"
                        favorite-key-prefix="saved"
                        wire:key="saved-listing-{{ $listing->id }}"
                    />
                @endforeach
            </div>

            <x-marketplace.pagination :paginator="$listings" />
        @endif
    </section>
</div>
