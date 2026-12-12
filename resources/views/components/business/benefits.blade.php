@props(['section'])

<section
    id="business-benefits"
    data-source="{{ $section['source'] }}"
    aria-labelledby="business-benefits-title"
    class="rounded-3xl bg-surface-2 px-4 py-10 sm:px-8 sm:py-14 lg:px-12"
>
    <div class="business-reveal mb-9 max-w-2xl">
        <h2 id="business-benefits-title" class="text-balance text-3xl font-extrabold leading-[1.08] tracking-tight text-txt sm:text-4xl lg:text-5xl">
            {{ $section['title'] }}
        </h2>
        <p class="mt-4 max-w-lg text-sm leading-relaxed text-muted sm:text-base">{{ $section['description'] }}</p>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-6">
        @foreach ($section['cards'] as $card)
            <div
                class="business-reveal {{ $loop->index < 2 ? 'sm:col-span-2 lg:col-span-3' : ($loop->last ? 'sm:col-span-2 lg:col-span-2' : 'lg:col-span-2') }}"
                style="--business-reveal-delay: {{ $loop->index * 70 }}ms"
            >
                <article class="business-benefit-card flex h-full flex-col gap-4 rounded-3xl border border-line bg-surface p-5 sm:p-6">
                    <div>
                        <span class="grid size-11 place-items-center rounded-xl bg-primary-soft text-primary">
                            <x-dynamic-component :component="'lucide-'.$card['icon']" class="size-5" aria-hidden="true" />
                        </span>
                        <h3 class="mt-4 text-xl font-extrabold leading-tight tracking-tight text-txt">{{ $card['title'] }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-muted">{{ $card['text'] }}</p>
                    </div>

                    <div class="business-benefit-preview mt-auto rounded-2xl border border-line bg-surface-2 p-3">
                        @if ($card['preview']['kind'] === 'store')
                            <div class="business-slide flex items-center gap-2 rounded-xl border border-line bg-surface p-2.5" style="--business-item-delay: 160ms">
                                <span class="grid size-8 shrink-0 place-items-center rounded-full bg-primary text-[10px] font-extrabold text-white">{{ $card['preview']['avatar'] }}</span>
                                <span class="min-w-0">
                                    <span class="block text-xs font-extrabold text-txt">{{ $card['preview']['name'] }}</span>
                                    <span class="block truncate font-mono text-[10px] font-semibold text-muted">{{ $card['preview']['url'] }}</span>
                                </span>
                                <span class="ml-auto shrink-0 rounded-full bg-primary-soft px-2 py-1 text-[10px] font-extrabold text-primary">{{ $card['preview']['badge'] }}</span>
                            </div>
                            @foreach ($card['preview']['rows'] as $row)
                                <div class="business-slide mt-2 flex items-center justify-between gap-3 rounded-xl border border-line bg-surface px-3 py-2 text-[11px] font-bold text-txt" style="--business-item-delay: {{ 300 + $loop->index * 150 }}ms">
                                    <span class="truncate">{{ $row['label'] }}</span>
                                    <span class="shrink-0">{{ $row['value'] }}</span>
                                </div>
                            @endforeach
                        @elseif ($card['preview']['kind'] === 'balance')
                            <div class="business-pop text-xs font-semibold text-muted" style="--business-item-delay: 160ms">{{ $card['preview']['label'] }}</div>
                            <div class="business-pop mt-1 text-3xl font-extrabold tracking-tight text-txt" style="--business-item-delay: 300ms">{{ $card['preview']['value'] }}</div>
                            <div class="mt-3 flex h-2 overflow-hidden rounded-full bg-line">
                                <span class="business-bar block h-full rounded-full bg-primary" style="--business-bar-width: {{ $card['preview']['available_percent'] }}%"></span>
                                <span class="block h-full grow bg-warning"></span>
                            </div>
                            <div class="mt-2 flex flex-wrap justify-between gap-x-3 gap-y-1 text-[10px] font-bold text-muted">
                                <span><span class="mr-1.5 inline-block size-2 rounded-full bg-primary"></span>{{ $card['preview']['available_label'] }}</span>
                                <span><span class="mr-1.5 inline-block size-2 rounded-full bg-warning"></span>{{ $card['preview']['hold_label'] }}</span>
                            </div>
                        @elseif ($card['preview']['kind'] === 'chips')
                            <div class="flex flex-wrap gap-2">
                                @foreach ($card['preview']['items'] as $item)
                                    <span class="business-pop rounded-full border border-line bg-surface px-3 py-1.5 text-[11px] font-bold text-muted" style="--business-item-delay: {{ 150 + $loop->index * 120 }}ms">{{ $item['label'] }}</span>
                                @endforeach
                            </div>
                        @elseif ($card['preview']['kind'] === 'events')
                            @foreach ($card['preview']['items'] as $item)
                                <div class="business-slide {{ $loop->first ? '' : 'mt-2' }} flex items-center rounded-xl border border-line bg-surface px-3 py-2 text-xs font-bold text-txt" style="--business-item-delay: {{ 150 + $loop->index * 150 }}ms">
                                    <span class="font-mono">{{ $item['label'] }}</span>
                                    <span class="ml-auto rounded-full bg-primary-soft px-2 py-0.5 text-[10px] font-extrabold text-primary">{{ $item['status'] }}</span>
                                </div>
                            @endforeach
                        @else
                            @foreach ($card['preview']['items'] as $item)
                                <div class="business-slide {{ $loop->first ? '' : 'mt-2' }} flex items-center rounded-xl border border-line bg-surface px-3 py-2 text-xs font-bold text-txt" style="--business-item-delay: {{ 150 + $loop->index * 150 }}ms">
                                    <span>{{ $item['label'] }}</span>
                                    <span class="ml-auto">{{ $item['value'] }}</span>
                                </div>
                            @endforeach
                        @endif
                    </div>
                </article>
            </div>
        @endforeach
    </div>

    <div class="business-reveal mt-7 flex flex-wrap gap-x-8 gap-y-3 border-t border-line pt-6">
        @foreach ($section['guarantees'] as $guarantee)
            <span class="inline-flex items-center gap-2 text-sm font-semibold text-txt">
                <span class="grid size-5 place-items-center rounded-full bg-primary-soft text-primary">
                    <x-lucide-check class="size-3" stroke-width="3" aria-hidden="true" />
                </span>
                {{ $guarantee }}
            </span>
        @endforeach
    </div>
    <p class="mt-5 text-xs leading-relaxed text-muted">{{ $section['disclaimer'] }}</p>
</section>
