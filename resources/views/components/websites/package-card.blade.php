@props(['package'])

@php
    $media = $package->display;
@endphp

<article {{ $attributes->merge(['class' => 'group relative flex flex-col overflow-hidden rounded-3xl border border-line bg-surface shadow-soft transition hover:-translate-y-0.5 hover:border-primary']) }}>
    <div class="relative aspect-[16/10] overflow-hidden bg-surface-2">
        @if ($media['url'])
            <img src="{{ $media['url'] }}" alt="{{ $media['alt'] ?: $package->name }}" loading="lazy" decoding="async" class="size-full object-cover transition duration-300 group-hover:scale-[1.03]">
        @else
            <div class="grid size-full place-items-center bg-linear-to-br from-brand-soft via-surface-2 to-primary/10 text-5xl font-extrabold text-primary-ink" aria-hidden="true">
                {{ mb_strtoupper(mb_substr($package->name, 0, 1)) }}
            </div>
        @endif

        <div class="absolute left-3 top-3 flex flex-wrap gap-1.5">
            @if ($package->is_featured)
                <span class="rounded-full bg-primary px-2.5 py-1 text-[0.65rem] font-extrabold text-primary-foreground">{{ __('Featured') }}</span>
            @endif
            <span class="rounded-full bg-black/65 px-2.5 py-1 text-[0.65rem] font-extrabold text-white">{{ $package->license_type->label() }}</span>
        </div>
    </div>

    <div class="flex flex-1 flex-col gap-3 p-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="w-fit rounded-full bg-surface-2 px-2.5 py-1 text-[0.7rem] font-bold text-muted">{{ $package->category->name }}</span>
            @if ($package->delivery_days > 0)
                <span class="inline-flex items-center gap-1 text-[0.7rem] font-semibold text-muted">
                    <flux:icon.clock variant="mini" class="size-3.5" />
                    {{ trans_choice(':count day|:count days', $package->delivery_days, ['count' => $package->delivery_days]) }}
                </span>
            @endif
        </div>

        <h2 class="line-clamp-2 text-sm font-extrabold leading-snug">
            <a href="{{ route('websites.show', ['slug' => $package->slug]) }}" wire:navigate class="after:absolute after:inset-0 hover:text-primary-ink">
                {{ $package->name }}
            </a>
        </h2>
        <p class="line-clamp-2 text-xs leading-relaxed text-muted">{{ $package->short_description }}</p>

        @if ($package->technology_stack)
            <div class="flex flex-wrap gap-1.5">
                @foreach (array_slice($package->technology_stack, 0, 3) as $technology)
                    <span wire:key="website-card-{{ $package->id }}-tech-{{ $loop->index }}" class="rounded-full border border-line px-2 py-0.5 text-[10px] font-semibold text-muted">{{ $technology }}</span>
                @endforeach
                @if (count($package->technology_stack) > 3)
                    <span class="rounded-full border border-line px-2 py-0.5 text-[10px] font-semibold text-muted">+{{ count($package->technology_stack) - 3 }}</span>
                @endif
            </div>
        @endif

        <div class="mt-auto flex items-end justify-between gap-3 border-t border-line pt-3">
            <div>
                <p class="text-lg font-extrabold leading-none">{{ $package->formattedPrice() }}</p>
                @if ($package->purchases_count > 0)
                    <p class="mt-1 text-[10px] text-muted">{{ trans_choice(':count purchase|:count purchases', $package->purchases_count, ['count' => number_format($package->purchases_count)]) }}</p>
                @endif
            </div>
            <span class="relative z-10 rounded-xl bg-primary-soft px-3 py-2 text-xs font-extrabold text-primary-ink">{{ __('View details') }}</span>
        </div>
    </div>
</article>
