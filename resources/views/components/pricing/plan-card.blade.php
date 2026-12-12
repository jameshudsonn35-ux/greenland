@props([
    'plan',
    'ctaUrl' => '/register',
    'ctaLabel' => 'Create an account',
])

@php
    $monthlyPrice = $plan['prices']['monthly']['formatted'] ?? null;
    $yearlyPrice = $plan['prices']['yearly']['formatted'] ?? null;
@endphp

<article
    aria-labelledby="{{ $plan['heading_id'] }}"
    class="relative flex h-full flex-col overflow-hidden rounded-3xl border {{ $plan['is_popular'] ? 'border-primary ring-2 ring-primary/15' : 'border-line' }} bg-surface p-5 shadow-sm sm:p-6"
>
    @if ($plan['is_popular'])
        <span class="absolute right-4 top-4 rounded-full bg-primary px-3 py-1 text-[10px] font-extrabold uppercase tracking-wide text-primary-foreground">
            {{ __('Most popular') }}
        </span>
    @endif

    <div class="flex items-start gap-3 pr-20">
        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary/10 text-primary">
            <x-dynamic-component :component="'lucide-'.$plan['icon']" class="size-5" aria-hidden="true" />
        </span>
        <div class="min-w-0">
            <h3 id="{{ $plan['heading_id'] }}" class="text-xl font-extrabold tracking-tight text-txt">{{ $plan['name'] }}</h3>
            <p class="mt-1 text-sm leading-relaxed text-muted">{{ $plan['description'] }}</p>
        </div>
    </div>

    <div class="mt-6 border-b border-line pb-5">
        @if ($monthlyPrice !== null)
            <p class="flex items-baseline gap-2">
                <span class="text-4xl font-extrabold tracking-tight text-txt">{{ $monthlyPrice }}</span>
                <span class="text-sm font-semibold text-muted">{{ __('/ month') }}</span>
            </p>
        @else
            <p class="text-lg font-extrabold text-txt">{{ __('Pricing unavailable') }}</p>
        @endif

        @if ($yearlyPrice !== null)
            <p class="mt-1 text-xs font-semibold text-muted">{{ __('Or :price billed yearly', ['price' => $yearlyPrice]) }}</p>
        @endif

        <p class="mt-4 rounded-xl bg-surface-2 px-3 py-2.5 text-xs font-semibold text-muted">
            <span class="font-extrabold text-txt">{{ $plan['commission'] }}</span>
            {{ __('seller commission on completed sales') }}
        </p>
    </div>

    <ul class="mt-5 flex-1 space-y-3">
        @foreach ($plan['features'] as $feature)
            <li class="flex items-start gap-3 text-sm">
                <span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full {{ $feature['included'] ? 'bg-primary/10 text-primary' : 'bg-surface-2 text-muted' }}">
                    @if ($feature['included'])
                        <x-lucide-check class="size-3" stroke-width="3" aria-hidden="true" />
                    @else
                        <x-lucide-minus class="size-3" stroke-width="2.5" aria-hidden="true" />
                    @endif
                </span>
                <span class="min-w-0 flex-1 leading-relaxed text-muted">{{ $feature['label'] }}</span>
                <span class="shrink-0 text-right font-extrabold text-txt">{{ $feature['value'] }}</span>
            </li>
        @endforeach
    </ul>

    <a href="{{ $ctaUrl }}" class="mt-6 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl {{ $plan['is_popular'] ? 'bg-primary text-primary-foreground hover:bg-primary-hover' : 'border border-line bg-surface text-txt hover:border-primary/40 hover:bg-surface-2' }} px-4 py-3 text-sm font-bold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
        {{ $ctaLabel }}
        <x-lucide-arrow-right class="size-4" aria-hidden="true" />
    </a>
</article>