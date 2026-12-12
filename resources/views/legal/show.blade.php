<x-layouts::public :title="$metaTitle" :description="$metaDescription">
    <div class="mx-auto max-w-[1020px] space-y-5 px-4 sm:px-8">
        <div>
            <a href="{{ route('legal.index') }}" wire:navigate class="inline-flex min-h-10 items-center gap-2 rounded-lg px-2 text-sm font-bold text-primary transition hover:bg-primary/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                <x-lucide-arrow-left class="size-4" aria-hidden="true" />
                {{ __('All legal policies') }}
            </a>
        </div>

        <header class="rounded-3xl bg-surface-2 px-5 py-8 sm:px-8 sm:py-10 lg:px-10">
            <span class="inline-flex items-center gap-2 rounded-full border border-line bg-surface px-3 py-1.5 text-xs font-bold text-muted">
                <x-lucide-shield-check class="size-3.5 text-primary" aria-hidden="true" />
                {{ __('Policy details') }}
            </span>
            <h1 class="mt-4 text-3xl font-extrabold leading-tight tracking-tight text-txt sm:text-4xl">{{ $policy->title }}</h1>

            @if (filled($policy->subtitle))
                <p class="mt-2 text-base font-semibold text-muted">{{ $policy->subtitle }}</p>
            @endif

            @if (filled($policy->summary))
                <p class="mt-4 max-w-3xl text-sm leading-relaxed text-muted sm:text-base">{{ $policy->summary }}</p>
            @endif

            <dl class="mt-6 flex flex-wrap gap-2.5">
                <div class="inline-flex items-center gap-2 rounded-xl border border-line bg-surface px-3.5 py-2.5">
                    <dt class="text-xs font-semibold text-muted">{{ __('Version') }}</dt>
                    <dd class="text-xs font-extrabold text-txt">{{ $policy->version }}</dd>
                </div>
                <div class="inline-flex items-center gap-2 rounded-xl border border-line bg-surface px-3.5 py-2.5">
                    <dt class="text-xs font-semibold text-muted">{{ __('Effective') }}</dt>
                    <dd class="text-xs font-extrabold text-txt">{{ $policy->effective_date->format('M j, Y') }}</dd>
                </div>
                @if ($policy->last_reviewed_at)
                    <div class="inline-flex items-center gap-2 rounded-xl border border-line bg-surface px-3.5 py-2.5">
                        <dt class="text-xs font-semibold text-muted">{{ __('Last reviewed') }}</dt>
                        <dd class="text-xs font-extrabold text-txt">{{ $policy->last_reviewed_at->format('M j, Y') }}</dd>
                    </div>
                @endif
                @if ($policy->requires_acceptance)
                    <div class="inline-flex items-center gap-2 rounded-xl border border-primary/20 bg-primary/5 px-3.5 py-2.5 text-primary">
                        <x-lucide-check class="size-3.5" aria-hidden="true" />
                        <dt class="text-xs font-bold">{{ __('Acceptance required') }}</dt>
                    </div>
                @endif
            </dl>
        </header>

        <article class="rounded-3xl border border-line bg-surface px-5 py-8 sm:px-8 sm:py-10 lg:px-10">
            <div class="policy-content max-w-none text-sm leading-7 text-muted sm:text-base
                        [&_h1:first-child]:hidden
                        [&_h2]:mt-10 [&_h2]:border-b [&_h2]:border-line [&_h2]:pb-2 [&_h2]:text-2xl [&_h2]:font-extrabold [&_h2]:tracking-tight [&_h2]:text-txt
                        [&_h3]:mt-8 [&_h3]:text-lg [&_h3]:font-extrabold [&_h3]:text-txt
                        [&_p]:mt-4 [&_p]:leading-7
                        [&_ul]:my-4 [&_ul]:list-disc [&_ul]:space-y-2 [&_ul]:pl-6
                        [&_ol]:my-4 [&_ol]:list-decimal [&_ol]:space-y-2 [&_ol]:pl-6
                        [&_li]:pl-1 [&_li]:leading-7
                        [&_a]:font-semibold [&_a]:text-primary [&_a]:underline [&_a]:underline-offset-4
                        [&_strong]:font-bold [&_strong]:text-txt
                        [&_blockquote]:my-6 [&_blockquote]:border-l-4 [&_blockquote]:border-primary [&_blockquote]:pl-4
                        [&_hr]:my-8 [&_hr]:border-line
                        [&_code]:rounded [&_code]:bg-surface-2 [&_code]:px-1.5 [&_code]:py-0.5 [&_code]:text-[0.9em]">
                {!! $policy->renderedContent() !!}
            </div>
        </article>

        @if ($relatedPolicies->isNotEmpty())
            <section class="rounded-3xl bg-surface-2 px-5 py-7 sm:px-8 sm:py-8" aria-labelledby="related-policies-title">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="text-xs font-extrabold uppercase tracking-[0.16em] text-primary">{{ __('More to read') }}</p>
                        <h2 id="related-policies-title" class="mt-1 text-xl font-extrabold text-txt">{{ __('Other legal policies') }}</h2>
                    </div>
                    <a href="{{ route('legal.index') }}" wire:navigate class="inline-flex min-h-10 items-center gap-2 self-start rounded-lg px-2 text-sm font-bold text-primary transition hover:bg-primary/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 sm:self-auto">
                        {{ __('View all policies') }}
                        <x-lucide-arrow-right class="size-4" aria-hidden="true" />
                    </a>
                </div>
                <ul class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach ($relatedPolicies as $relatedPolicy)
                        <li>
                            <a href="{{ route('legal.show', $relatedPolicy->slug) }}" wire:navigate class="flex min-h-12 items-center justify-between gap-3 rounded-xl border border-line bg-surface px-4 py-3 text-sm font-bold text-txt transition hover:border-primary/40 hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                                <span>{{ $relatedPolicy->title }}</span>
                                <x-lucide-arrow-right class="size-4 shrink-0" aria-hidden="true" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-layouts::public>
