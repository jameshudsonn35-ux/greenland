@props(['service'])

@php
    $plans = $service->plans->sortBy('price')->values();
    $cheapest = $plans->first();
    $display = $service->displayMedia();
    $color = preg_match('/^#[0-9a-f]{6}$/i', (string) $service->color) === 1 ? $service->color : '#0F766E';
@endphp

<article {{ $attributes->class('group flex flex-col overflow-hidden rounded-2xl border border-line bg-surface shadow-soft transition hover:border-primary/40 hover:shadow-md') }}>
    <button
        type="button"
        wire:click="$dispatch('open-premium', { serviceId: {{ $service->id }} })"
        aria-label="{{ __('View :name subscription plans', ['name' => $service->name]) }}"
        class="flex flex-1 flex-col text-left focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary/40"
    >
        <span class="flex items-center gap-3 px-4 pb-3 pt-4" style="background: linear-gradient(135deg, {{ $color }}24, transparent 75%)">
            <span class="grid size-12 shrink-0 place-items-center overflow-hidden rounded-xl text-white shadow-soft" style="background-color: {{ $color }}">
                @if ($display['type'] === 'image' && $display['url'])
                    <img src="{{ $display['url'] }}" alt="" loading="lazy" class="size-full object-cover">
                @elseif ($display['type'] === 'icon' && $display['icon'])
                    <x-dynamic-component :component="'heroicon-o-'.$display['icon']" class="size-6" aria-hidden="true" />
                @elseif ($display['type'] === 'glyph' && $display['glyph'])
                    <span class="text-2xl" aria-hidden="true">{{ $display['glyph'] }}</span>
                @else
                    <x-heroicon-o-sparkles class="size-6" aria-hidden="true" />
                @endif
            </span>
            <span class="min-w-0 flex-1">
                <span class="block truncate text-sm font-extrabold text-txt">{{ $service->name }}</span>
                @if ($service->category)
                    <span class="block truncate text-[11px] font-semibold text-muted">{{ $service->category->name }}</span>
                @endif
            </span>
            @if ($service->is_featured)
                <span class="rounded-full bg-primary-soft px-2 py-1 text-[10px] font-extrabold text-primary">{{ __('Popular') }}</span>
            @endif
        </span>

        <span class="flex flex-1 flex-col gap-3 px-4 pb-4">
            @if ($service->short_description)
                <span class="line-clamp-2 min-h-8 text-xs leading-relaxed text-muted">{{ $service->short_description }}</span>
            @endif

            <span class="flex flex-wrap gap-1.5">
                @foreach ($plans->take(4) as $plan)
                    <span wire:key="service-{{ $service->id }}-plan-{{ $plan->id }}" class="rounded-full border border-line bg-surface-2 px-2.5 py-1 text-[10px] font-bold text-txt">{{ $plan->duration_label }}</span>
                @endforeach
            </span>

            <span class="mt-auto flex items-end justify-between gap-3 pt-1">
                <span>
                    @if ($cheapest)
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-muted">{{ __('From') }}</span>
                        <span class="text-lg font-extrabold tabular-nums text-txt">{{ \App\Support\Marketplace\MoneyFormatter::format($cheapest->price, $cheapest->currency_code) }}</span>
                    @endif
                </span>
                <span class="inline-flex items-center gap-1 rounded-full bg-primary px-3 py-2 text-[11px] font-bold text-primary-foreground group-hover:bg-primary-hover">
                    {{ __('Choose plan') }} <x-heroicon-m-arrow-right class="size-3.5" aria-hidden="true" />
                </span>
            </span>

            <span class="inline-flex w-fit items-center gap-1 text-[10px] font-semibold text-muted">
                <x-heroicon-m-check-badge class="size-3.5 text-success" aria-hidden="true" />
                {{ $service->method()->label() }}
            </span>
        </span>
    </button>
</article>
