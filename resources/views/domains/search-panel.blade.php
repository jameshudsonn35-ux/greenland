@php
    $copy = (array) config('domains.copy', []);
@endphp

<div class="mx-auto flex max-w-6xl flex-col gap-5 text-txt"
    x-data="domainSearch({
        planUrl: '{{ route('domains.plan') }}',
        checkUrl: '{{ route('domains.check') }}',
        checkoutUrl: '{{ route('domains.checkout') }}',
        q: @js($q),
        csrf: '{{ csrf_token() }}',
    })"
    x-init="if (q) search()">
    <header class="relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-primary-deep via-primary to-primary-hover px-5 py-6 text-white shadow-soft sm:flex sm:items-end sm:justify-between sm:gap-6 sm:px-8 sm:py-8">
        <div class="pointer-events-none absolute -right-20 -top-28 size-72 rounded-full border border-white/10" aria-hidden="true">
            <div class="absolute inset-8 rounded-full border border-white/10"></div>
            <div class="absolute inset-16 rounded-full border border-white/10"></div>
            <div class="absolute inset-24 rounded-full border border-white/10"></div>
        </div>
        <div class="relative min-w-0 max-w-2xl sm:flex-1">
            <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-wide text-white">
                <flux:icon.globe-alt variant="outline" class="size-4" />
                {{ __($copy['page']['eyebrow'] ?? 'Domains') }}
            </span>
            <h1 id="domain-search-title" class="mt-4 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                {{ __($copy['page']['title'] ?? 'Find the name your business deserves') }}
            </h1>
            <p class="mt-2 max-w-xl text-sm leading-relaxed text-white/80 sm:text-base">
                {{ __($copy['page']['description'] ?? '') }}
            </p>
        </div>
        <button type="button" x-on:click="$refs.howItWorks.showModal()" aria-haspopup="dialog"
            aria-controls="domain-how-it-works"
            class="relative mt-5 inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 text-sm font-bold text-white transition hover:bg-white/20 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white sm:mt-0">
            <flux:icon.information-circle variant="outline" class="size-4" />
            {{ __($copy['page']['how_it_works_button'] ?? 'How it works') }}
        </button>
    </header>

    @unless($ready)
        <x-ui.alert variant="warning" :title="__($copy['unavailable']['title'] ?? 'Domain registration is preparing')">
            {{ __($copy['unavailable']['description'] ?? 'Domain registration is not open yet.') }}
        </x-ui.alert>
    @endunless

    <dialog
        id="domain-how-it-works"
        x-ref="howItWorks"
        x-on:click="if ($event.target === $refs.howItWorks) $refs.howItWorks.close()"
        aria-labelledby="domain-how-title"
        class="m-auto max-h-[90dvh] w-[min(94vw,42rem)] overflow-hidden rounded-3xl border border-line bg-surface p-0 text-txt shadow-lift backdrop:bg-black/55 backdrop:backdrop-blur-sm"
    >
        <div class="flex max-h-[90dvh] flex-col">
            <div class="flex items-start justify-between gap-4 border-b border-line px-5 py-4 sm:px-6">
                <div>
                    <h2 id="domain-how-title" class="text-lg font-extrabold tracking-tight">{{ __($copy['how_it_works']['title'] ?? 'How domain registration works') }}</h2>
                    <p class="mt-1 text-sm text-muted">{{ __($copy['how_it_works']['intro'] ?? '') }}</p>
                </div>
                <button type="button" x-on:click="$refs.howItWorks.close()" aria-label="{{ __('Close') }}"
                    class="grid size-10 shrink-0 place-items-center rounded-xl text-muted transition hover:bg-surface-2 hover:text-txt">
                    <flux:icon.x-mark variant="outline" class="size-5" />
                </button>
            </div>
            <div class="flex min-h-0 flex-col gap-5 overflow-y-auto p-5 sm:p-6">
                <ol class="flex flex-col gap-3">
                    @foreach((array) data_get($copy, 'how_it_works.steps', []) as $step)
                        <li class="flex gap-3 rounded-2xl border border-line bg-surface-2/60 p-4">
                            <span class="grid size-8 shrink-0 place-items-center rounded-xl bg-primary-soft text-sm font-extrabold text-primary">{{ $loop->iteration }}</span>
                            <div>
                                <h3 class="text-sm font-extrabold">{{ __($step['title']) }}</h3>
                                <p class="mt-1 text-sm leading-relaxed text-muted">{{ __($step['description']) }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
                <x-ui.alert variant="warning">
                    {{ __($copy['how_it_works']['note'] ?? '') }}
                </x-ui.alert>
            </div>
        </div>
    </dialog>

    <x-ui.alert variant="danger" x-show="error" x-cloak>
        <span x-text="error"></span>
    </x-ui.alert>

    <section class="rounded-3xl border border-line bg-surface p-4 shadow-soft sm:p-5" aria-labelledby="domain-search-form-title">
        <div class="mb-4">
            <h2 id="domain-search-form-title" class="text-base font-extrabold tracking-tight">{{ __('Search for a domain') }}</h2>
            <p class="mt-1 text-sm text-muted">{{ __('Enter a name or a complete domain to get started.') }}</p>
        </div>
        <form class="flex flex-col gap-3 sm:flex-row" x-on:submit.prevent="search()" role="search">
            <label class="relative flex-1">
                <span class="sr-only">{{ __('Domain name') }}</span>
                <flux:icon.magnifying-glass variant="outline" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-muted" />
                <input type="text" x-model="q" maxlength="253" autocomplete="off" autocapitalize="off" spellcheck="false"
                    placeholder="{{ __('yourbusiness.com or just yourbusiness') }}"
                    class="h-14 w-full rounded-xl border border-line bg-surface-2 pl-12 pr-4 text-base font-semibold text-txt outline-none placeholder:text-muted focus:border-primary focus:ring-4 focus:ring-primary/10">
            </label>
            <button type="submit"
                class="inline-flex min-h-14 w-full shrink-0 items-center justify-center gap-2 rounded-xl bg-primary px-6 text-sm font-extrabold text-primary-foreground shadow-sm transition hover:bg-primary-hover focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto"
                :disabled="loading || !q.trim()">
                <flux:icon.magnifying-glass x-show="!loading" variant="outline" class="size-4" />
                <flux:icon.arrow-path x-show="loading" x-cloak variant="outline" class="size-4 animate-spin" />
                <span x-show="!loading">{{ __('Search') }}</span>
                <span x-show="loading" x-cloak>{{ __('Checking') }}…</span>
            </button>
        </form>

        <div class="mt-4 flex flex-wrap items-center gap-2 text-xs">
            <span class="text-muted">{{ __('Popular') }}:</span>
            @foreach($popular as $item)
                <button type="button" x-on:click="q = q.split('.')[0] || '{{ __('yourbusiness') }}'; q = q + '.{{ $item['tld'] }}'; search()"
                    class="rounded-full border border-line bg-surface-2 px-3 py-1.5 font-bold text-txt transition hover:border-primary/40 hover:text-primary">
                    .{{ $item['tld'] }}
                </button>
            @endforeach
        </div>
    </section>

    <section x-show="results.length" x-cloak class="space-y-3" aria-live="polite" aria-label="{{ __('Domain search results') }}">
        <template x-for="result in results" :key="result.domain">
            <article class="flex flex-col gap-4 rounded-2xl border border-line bg-surface p-4 shadow-soft sm:flex-row sm:items-center sm:p-5"
                :class="result.status === 'available' ? 'border-primary/40' : ''">
                <div class="min-w-0 flex-1">
                    <p class="truncate text-base font-extrabold tracking-tight text-txt" x-text="result.domain"></p>
                    <p class="mt-1 text-xs"
                        :class="result.status === 'available' ? 'text-success' : (['invalid','taken','unsupported','restricted','premium'].includes(result.status) ? 'text-muted' : 'text-warning')">
                        <span x-show="result.status === 'loading'" class="inline-flex items-center gap-2">
                            <span class="size-3 animate-spin rounded-full border-2 border-line border-t-primary"></span>{{ __('Checking') }}…
                        </span>
                        <span x-show="result.status === 'available'">{{ __('Available') }}</span>
                        <span x-show="!['loading','available'].includes(result.status)" x-text="result.message || ''"></span>
                    </p>
                </div>
                <div class="flex shrink-0 gap-2" x-show="result.status === 'unknown'">
                    <button type="button" x-on:click="continueToOrder(result.domain)"
                        class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-primary px-5 text-sm font-extrabold text-primary-foreground shadow-sm transition hover:bg-primary-hover focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary sm:w-auto">
                        {{ __('Continue') }}
                    </button>
                </div>
            </article>
        </template>
    </section>

    <x-ui.empty-state
        x-show="searched && !loading && results.length === 0"
        x-cloak
        icon="globe"
        :title="__('No matching domain extensions')"
        :text="__('Try a shorter name or search using a specific extension such as .com or .ng.')"
    />
</div>

@pushOnce('scripts', 'domain-search')
<script>
    function domainSearch(cfg) {
        return {
            q: cfg.q || '',
            loading: false,
            results: [],
            searched: false,
            error: '',
            ctrl: null,
            headers() {
                return {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': cfg.csrf,
                    'X-Requested-With': 'XMLHttpRequest',
                };
            },
            async json(response) {
                const body = await response.json().catch(() => ({}));
                if (!response.ok) {
                    throw new Error(body.message || '{{ __('Something went wrong. Please try again.') }}');
                }
                return body;
            },
            async search() {
                const q = this.q.trim();
                if (!q) return;

                this.ctrl?.abort();
                this.ctrl = new AbortController();
                this.error = '';
                this.loading = true;
                this.results = [];
                this.searched = false;

                try {
                    const plan = await this.json(await fetch(cfg.planUrl + '?q=' + encodeURIComponent(q), {
                        headers: this.headers(),
                        signal: this.ctrl.signal,
                    }));
                    this.searched = true;
                    this.results = plan.domains.map(domain => ({ domain, status: 'loading' }));
                    await Promise.all(plan.chunks.map(chunks => this.chunk(chunks)));
                } catch (error) {
                    if (error.name !== 'AbortError') this.error = error.message;
                } finally {
                    this.loading = false;
                }
            },
            async chunk(domains) {
                try {
                    const response = await this.json(await fetch(cfg.checkUrl, {
                        method: 'POST',
                        headers: this.headers(),
                        body: JSON.stringify({ domains }),
                        signal: this.ctrl.signal,
                    }));
                    response.results.forEach(result => {
                        const index = this.results.findIndex(item => item.domain === result.domain);
                        if (index > -1) this.results[index] = result;
                    });
                } catch (error) {
                    if (error.name === 'AbortError') return;
                    domains.forEach(domain => {
                        const index = this.results.findIndex(item => item.domain === domain);
                        if (index > -1) {
                            this.results[index] = {
                                domain,
                                status: 'error',
                                message: '{{ __('We could not check this right now. Please try again.') }}',
                            };
                        }
                    });
                }
            },
            continueToOrder(domain) {
                const url = cfg.checkoutUrl + '?quote=' + encodeURIComponent(domain);
                window.location.href = url;
            },
        };
    }
</script>
@endPushOnce
