@php($meta = (array) ($page['meta'] ?? []))

<x-layouts::public :title="$meta['title'] ?? ($page['title'] ?? null)" :description="$meta['description'] ?? null">
    <div class="mx-auto max-w-[1280px] space-y-6 px-4 sm:px-8">
        <section class="relative overflow-hidden rounded-3xl bg-surface-2 px-5 py-10 sm:px-8 sm:py-14 lg:px-12" aria-labelledby="legal-index-title">
            <div class="pointer-events-none absolute -right-20 -top-24 size-80 rounded-full bg-primary/10 blur-3xl" aria-hidden="true"></div>
            <div class="relative max-w-3xl">
                <span class="inline-flex items-center gap-2 rounded-full border border-line bg-surface px-3 py-1.5 text-xs font-bold text-muted">
                    <x-lucide-shield-check class="size-3.5 text-primary" aria-hidden="true" />
                    {{ $page['eyebrow'] }}
                </span>
                <h1 id="legal-index-title" class="mt-5 text-4xl font-extrabold leading-[1.05] tracking-tight text-txt sm:text-5xl lg:text-6xl">
                    {{ $page['title'] }}
                </h1>
                <p class="mt-5 max-w-2xl text-base leading-relaxed text-muted sm:text-lg">
                    {{ $page['description'] }}
                </p>
            </div>
        </section>

        @if ($policies->isNotEmpty())
            <section aria-labelledby="legal-policy-list-title" class="rounded-3xl border border-line bg-surface px-5 py-8 sm:px-8 sm:py-10 lg:px-12">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="text-xs font-extrabold uppercase tracking-[0.16em] text-primary">{{ __('Current policies') }}</p>
                        <h2 id="legal-policy-list-title" class="mt-2 text-2xl font-extrabold tracking-tight text-txt sm:text-3xl">
                            {{ __('Choose a policy to read') }}
                        </h2>
                    </div>
                    <p class="text-sm font-semibold text-muted">
                        {{ $policies->count() }} {{ trans_choice('policy|policies', $policies->count()) }}
                    </p>
                </div>

                <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($policies as $policy)
                        <article class="flex h-full flex-col rounded-2xl border border-line bg-surface-2 p-5 transition-colors hover:border-primary/30 sm:p-6">
                            <div class="flex items-start justify-between gap-3">
                                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary/10 text-primary">
                                    <x-lucide-file-text class="size-5" aria-hidden="true" />
                                </span>
                                @if ($policy->requires_acceptance)
                                    <span class="rounded-full border border-line bg-surface px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wide text-muted">
                                        {{ __('Acceptance required') }}
                                    </span>
                                @endif
                            </div>

                            <h3 class="mt-4 text-lg font-extrabold leading-snug text-txt">
                                <a href="{{ route('legal.show', $policy->slug) }}" wire:navigate class="rounded-sm outline-none transition-colors hover:text-primary focus-visible:ring-2 focus-visible:ring-primary/40">
                                    {{ $policy->title }}
                                </a>
                            </h3>

                            @if (filled($policy->subtitle))
                                <p class="mt-1 text-sm font-semibold text-muted">{{ $policy->subtitle }}</p>
                            @endif

                            @if (filled($policy->summary))
                                <p class="mt-3 flex-1 text-sm leading-relaxed text-muted">{{ $policy->summary }}</p>
                            @endif

                            <div class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-line pt-4 text-xs text-muted">
                                <span>{{ __('Version :version', ['version' => $policy->version]) }}</span>
                                <span>{{ __('Effective :date', ['date' => $policy->effective_date->format('M j, Y')]) }}</span>
                            </div>

                            <a href="{{ route('legal.show', $policy->slug) }}" wire:navigate class="mt-4 inline-flex min-h-10 items-center gap-2 self-start rounded-lg px-2 text-sm font-bold text-primary transition hover:bg-primary/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                                {{ __('Read policy') }}
                                <x-lucide-arrow-right class="size-4" aria-hidden="true" />
                            </a>
                        </article>
                    @endforeach
                </div>
            </section>
        @else
            <section class="rounded-3xl border border-dashed border-line bg-surface px-5 py-12 text-center sm:px-8" aria-labelledby="legal-empty-title">
                <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-surface-2 text-muted">
                    <x-lucide-file-text class="size-6" aria-hidden="true" />
                </span>
                <h2 id="legal-empty-title" class="mt-4 text-xl font-extrabold text-txt">{{ $page['empty_title'] }}</h2>
                <p class="mx-auto mt-2 max-w-xl text-sm leading-relaxed text-muted">{{ $page['empty_description'] }}</p>
            </section>
        @endif

        <p class="px-1 text-xs leading-relaxed text-muted">
            {{ __('Policies shown here are the published versions for your language. The effective date and version are listed on each policy.') }}
        </p>
    </div>
</x-layouts::public>
