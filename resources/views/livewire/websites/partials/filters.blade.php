@if (($showFiltersHeading ?? true))
    <div class="mb-4 flex items-center justify-between border-b border-line pb-4">
        <span class="flex items-center gap-2 text-sm font-extrabold">
            <flux:icon.funnel class="size-[18px] text-primary" />
            {{ __('Filters') }}
        </span>
        @if ($filterCount > 0)
            <button type="button" wire:click="clear" class="text-[11px] font-bold text-primary hover:underline">{{ __('Reset') }}</button>
        @endif
    </div>
@endif

@if ($currencies !== [])
    <section aria-labelledby="{{ $idPrefix }}-website-filter-currency">
        <label id="{{ $idPrefix }}-website-filter-currency" for="{{ $idPrefix }}-website-currency" class="mb-2.5 block px-1 text-[10px] font-bold uppercase tracking-wider text-muted">{{ __('Currency') }}</label>
        <select id="{{ $idPrefix }}-website-currency" wire:model.live="currency" class="h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm font-bold outline-none focus:border-primary">
            @foreach ($currencies as $code)
                <option value="{{ $code }}">{{ $code }}</option>
            @endforeach
        </select>
    </section>
@endif

<section aria-labelledby="{{ $idPrefix }}-website-filter-tech" class="mt-5 border-t border-line pt-5">
    <h3 id="{{ $idPrefix }}-website-filter-tech" class="mb-2.5 px-1 text-[10px] font-bold uppercase tracking-wider text-muted">{{ __('Technology') }}</h3>
    <div class="flex flex-wrap gap-1.5">
        <button type="button" wire:click="selectTechnology('')" aria-pressed="{{ $tech === '' ? 'true' : 'false' }}"
            @class([
                'rounded-full border px-3 py-1.5 text-xs font-semibold transition',
                'border-primary bg-primary text-primary-foreground' => $tech === '',
                'border-line bg-surface text-muted hover:border-primary hover:text-txt' => $tech !== '',
            ])>{{ __('Any technology') }}</button>
        @foreach ($technologies as $technology)
                @php
                    $on = $tech === $technology;
                @endphp
            <button type="button" wire:key="{{ $idPrefix }}-website-tech-{{ $loop->index }}" wire:click="selectTechnology(@js($technology))" aria-pressed="{{ $on ? 'true' : 'false' }}"
                @class([
                    'rounded-full border px-3 py-1.5 text-xs font-semibold transition',
                    'border-primary bg-primary text-primary-foreground' => $on,
                    'border-line bg-surface text-muted hover:border-primary hover:text-txt' => ! $on,
                ])>{{ $technology }}</button>
        @endforeach
    </div>
</section>

<section aria-labelledby="{{ $idPrefix }}-website-filter-price" class="mt-5 border-t border-line pt-5">
    <h3 id="{{ $idPrefix }}-website-filter-price" class="mb-2.5 px-1 text-[10px] font-bold uppercase tracking-wider text-muted">{{ __('Price range') }}</h3>
    <div class="grid grid-cols-2 gap-2">
        <div>
            <input id="{{ $idPrefix }}-website-min" type="text" inputmode="decimal" wire:model.live.debounce.600ms="min" class="h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm font-bold outline-none placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/15" placeholder="{{ __('Min') }}" aria-label="{{ __('Minimum price') }}">
            @error('min')<p class="mt-1 text-[10px] text-danger" role="alert">{{ $message }}</p>@enderror
        </div>
        <div>
            <input id="{{ $idPrefix }}-website-max" type="text" inputmode="decimal" wire:model.live.debounce.600ms="max" class="h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm font-bold outline-none placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/15" placeholder="{{ __('Max') }}" aria-label="{{ __('Maximum price') }}">
            @error('max')<p class="mt-1 text-[10px] text-danger" role="alert">{{ $message }}</p>@enderror
        </div>
    </div>
    @if ($currency !== '')
        <p class="mt-2 text-[10px] text-muted">{{ __('Prices are filtered in :currency.', ['currency' => $currency]) }}</p>
    @endif
</section>
