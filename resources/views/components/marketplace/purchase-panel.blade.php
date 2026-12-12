@props(['listing', 'variants', 'state', 'autoOpen' => false])

@php
    $prices = collect($variants)->mapWithKeys(fn ($v) => [$v->id => $v->priceLabel])->all();
    $default = $variants[0]->id ?? null;
    $protect = setting_bool('orders.protection_enabled', false);
    $label = setting('orders.protection_label', 'Order protection');
    $word = setting_bool('legal.allow_escrow_wording', false) ? $label : __('Order protection');
@endphp

<div
    x-data="{ variant: @js($default), prices: @js($prices) }"
    @if ($autoOpen) x-init="$nextTick(() => Livewire.dispatch('open-buy-modal', { productId: {{ $listing->id }}, variantId: variant }))" @endif
    class="space-y-4 rounded-3xl border border-line bg-surface p-5 shadow-soft"
>
    <div>
        <p class="text-3xl font-extrabold leading-none" x-text="prices[variant] ?? @js($listing->priceLabel)">{{ $variants[0]->priceLabel ?? $listing->priceLabel }}</p>
        @if ($listing->compareAtLabel && $variants === [])
            <p class="mt-1.5 text-sm text-muted"><span class="line-through">{{ $listing->compareAtLabel }}</span> <span class="font-extrabold text-danger-ink">−{{ $listing->discountPercent }}%</span></p>
        @endif
    </div>

    @if ($variants !== [])
        <fieldset class="space-y-2">
            <legend class="mb-2 text-xs font-extrabold">{{ __('Choose an option') }}</legend>
            @foreach ($variants as $v)
                <label class="flex cursor-pointer items-center justify-between gap-3 rounded-2xl border border-line p-3 has-checked:border-primary has-checked:bg-primary-soft">
                    <span class="flex items-center gap-2.5 text-sm font-bold">
                        <input type="radio" name="variant" value="{{ $v->id }}" x-model.number="variant" class="accent-primary" @disabled($v->stock !== null && $v->stock <= 0)>
                        {{ $v->name }}
                    </span>
                    <span class="text-sm font-extrabold">{{ $v->priceLabel }}</span>
                </label>
            @endforeach
        </fieldset>
    @endif

    @switch($state)
        @case('ready')
            <button type="button" x-on:click="Livewire.dispatch('open-buy-modal', { productId: {{ $listing->id }}, variantId: variant })" class="flex h-12 w-full items-center justify-center gap-2 rounded-2xl bg-primary text-sm font-extrabold text-primary-foreground hover:bg-primary-hover">
                <flux:icon.lock-closed variant="mini" class="size-4" /> {{ __('Buy now') }}
            </button>
            @break

        @case('guest')
            <a href="{{ route('marketplace.sign-in', ['slug' => $listing->slug]) }}" class="flex h-12 w-full items-center justify-center rounded-2xl bg-primary text-sm font-extrabold text-primary-foreground hover:bg-primary-hover">{{ __('Sign in to buy') }}</a>
            @if (Route::has('register'))
                <p class="text-center text-xs text-muted">{{ __('New here?') }} <a href="{{ route('register') }}" class="font-extrabold text-primary-ink underline underline-offset-4">{{ __('Create a free account') }}</a></p>
            @endif
            @break

        @case('own')
            <p class="rounded-2xl bg-surface-2 p-3 text-center text-sm font-bold text-muted">{{ __('This is your listing.') }}</p>
            @break

        @case('sold_out')
            <button type="button" disabled class="h-12 w-full cursor-not-allowed rounded-2xl bg-surface-2 text-sm font-extrabold text-muted">{{ __('Sold out') }}</button>
            @break

        @default
            <button type="button" disabled class="h-12 w-full cursor-not-allowed rounded-2xl bg-surface-2 text-sm font-extrabold text-muted">{{ __('Ordering opens soon') }}</button>
            <p class="text-center text-xs text-muted">{{ __('You can browse everything now. Ordering is switched on once payments are approved.') }}</p>
    @endswitch

    <ul class="space-y-2 border-t border-line pt-4 text-xs text-muted">
        <li class="flex gap-2"><flux:icon.check variant="mini" class="mt-0.5 size-3.5 shrink-0 text-primary" /> {{ __('Delivery details are shown only to you, after payment.') }}</li>
        @if ($protect)
            <li class="flex gap-2"><flux:icon.shield-check variant="mini" class="mt-0.5 size-3.5 shrink-0 text-primary" /> {{ __(':label applies until you confirm delivery or the :h-hour check window ends.', ['label' => $word, 'h' => (int) setting('orders.inspection_hours', 24)]) }}</li>
        @endif
        <li class="flex gap-2"><flux:icon.check variant="mini" class="mt-0.5 size-3.5 shrink-0 text-primary" /> {{ __('Never share your password or 2FA codes with anyone.') }}</li>
    </ul>
</div>