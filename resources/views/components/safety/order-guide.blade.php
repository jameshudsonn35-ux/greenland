@props(['section'])

<section id="safety-order-guide" data-source="{{ $section['source'] }}" aria-labelledby="safety-order-guide-title" class="overflow-hidden rounded-3xl border border-line bg-surface">
    <div class="border-b border-line px-5 py-8 sm:px-8 lg:px-10">
        <span class="text-xs font-extrabold uppercase tracking-[0.16em] text-primary">{{ $section['eyebrow'] }}</span>
        <h2 id="safety-order-guide-title" class="mt-3 text-3xl font-extrabold tracking-tight text-txt sm:text-4xl">{{ $section['title'] }}</h2>
        <p class="mt-3 max-w-3xl text-sm leading-relaxed text-muted sm:text-base">{{ $section['description'] }}</p>
    </div>

    <ol class="grid gap-px bg-line sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($section['items'] as $item)
            <li class="min-w-0 bg-surface p-5 sm:p-6">
                <div class="flex items-center justify-between gap-3">
                    <span class="grid size-10 place-items-center rounded-xl bg-primary-soft text-primary">
                        <x-dynamic-component :component="'lucide-'.$item['icon']" class="size-5" aria-hidden="true" />
                    </span>
                    <span class="font-mono text-xs font-bold text-muted">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                </div>
                <h3 class="mt-5 text-base font-extrabold text-txt">{{ $item['title'] }}</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">{{ $item['text'] }}</p>
            </li>
        @endforeach
    </ol>
</section>
