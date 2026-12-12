@props(['section'])

<section
    id="business-pricing"
    data-source="{{ $section['source'] }}"
    aria-labelledby="business-pricing-title"
    class="rounded-3xl border border-line bg-surface px-5 py-10 sm:px-10 sm:py-14 lg:px-14"
>
    <div class="grid items-center gap-9 lg:grid-cols-2 lg:gap-14">
        <div class="business-reveal">
            <h2 id="business-pricing-title" class="text-balance text-3xl font-extrabold leading-[1.08] tracking-tight text-txt sm:text-4xl lg:text-5xl">
                {{ $section['title'] }}
            </h2>
            <p class="mt-4 max-w-lg text-sm leading-relaxed text-muted sm:text-base">{{ $section['description'] }}</p>

            <ul class="mt-6 list-none space-y-3 p-0">
                @foreach ($section['features'] as $feature)
                    <li class="flex items-start gap-3 text-sm font-semibold text-txt">
                        <span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full bg-primary text-primary-foreground">
                            <x-lucide-check class="size-3" stroke-width="3" aria-hidden="true" />
                        </span>
                        {{ $feature }}
                    </li>
                @endforeach
            </ul>

            <a href="{{ route('pricing') }}" class="mt-6 inline-flex min-h-11 items-center gap-2 rounded-xl border border-line bg-surface px-4 py-3 text-sm font-bold text-txt hover:border-primary/40 hover:bg-surface-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                {{ __('Compare seller plans') }}
                <x-lucide-arrow-right class="size-4" aria-hidden="true" />
            </a>
            <p class="mt-3 text-xs leading-relaxed text-muted">{{ $section['sample_note'] }}</p>
        </div>

        <div class="business-reveal" style="--business-reveal-delay: 120ms">
            <div class="overflow-hidden rounded-3xl bg-[#0b1220] text-slate-200 shadow-xl">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-700 px-4 py-3">
                    <span class="font-mono text-xs text-slate-300">{{ $section['api_endpoint'] }}</span>
                    <span class="rounded-full border border-slate-700 bg-slate-800 px-2.5 py-1 text-[10px] font-extrabold text-slate-300">{{ $section['api_badge'] }}</span>
                </div>
                <pre class="m-0 overflow-x-auto px-4 py-5 font-mono text-xs leading-7 text-emerald-200 sm:px-5"><code>{{ json_encode($section['api_example'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</code></pre>
                <p class="border-t border-slate-700 px-4 py-3 font-mono text-[11px] leading-relaxed text-slate-400 sm:px-5"># {{ $section['api_comment'] }}</p>
            </div>
        </div>
    </div>
</section>
