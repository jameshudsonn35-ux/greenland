<div
    class="flex flex-col gap-5 text-txt"
    x-data="{
        sound: (() => { try { return localStorage.getItem('gl.numbers.sound') !== '0'; } catch (e) { return true; } })(),
        toggleSound() {
            this.sound = ! this.sound;
            try { localStorage.setItem('gl.numbers.sound', this.sound ? '1' : '0'); } catch (e) {}
        },
        chime() {
            if (! this.sound) return;
            try {
                const A = new (window.AudioContext || window.webkitAudioContext)();
                const o = A.createOscillator();
                const g = A.createGain();
                o.frequency.value = 880; g.gain.value = 0.05;
                o.connect(g); g.connect(A.destination); o.start();
                setTimeout(() => { o.stop(); A.close(); }, 180);
            } catch (e) {}
        }
    }"
    x-on:number-code-received.window="chime()"
>
    @php
        $country = $this->country;
        $service = $this->service;
        $cur = $this->current;
        $restriction = $this->restriction;
        $orders = $this->orders;
        $counts = $this->counts;
        $blockedType = \App\Enums\NumberRestrictionType::Blocked;
    @endphp

    <header class="relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-primary-deep via-primary to-primary-hover px-5 py-6 text-white shadow-soft sm:flex sm:items-end sm:justify-between sm:gap-6 sm:px-8 sm:py-8">
        <div class="pointer-events-none absolute -right-20 -top-28 size-72 rounded-full border border-white/10" aria-hidden="true">
            <div class="absolute inset-8 rounded-full border border-white/10"></div>
            <div class="absolute inset-16 rounded-full border border-white/10"></div>
            <div class="absolute inset-24 rounded-full border border-white/10"></div>
        </div>
        <div class="relative max-w-2xl">
            <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-wide text-white">
                <flux:icon.device-phone-mobile variant="outline" class="size-4" />
                Greenland verification
            </span>
            <h1 class="mt-4 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">Temporary numbers</h1>
            <p class="mt-2 max-w-xl text-sm leading-relaxed text-white/80 sm:text-base">
                Pick a country and an app, choose a price, and receive your verification code.
            </p>
        </div>
        <button
            type="button"
            x-on:click="$refs.howItWorks.showModal()"
            aria-haspopup="dialog"
            aria-controls="numbers-how-it-works"
            class="relative mt-5 inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 text-sm font-bold text-white transition hover:bg-white/20 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white sm:mt-0"
        >
            <flux:icon.information-circle variant="outline" class="size-4" />
            How it works
        </button>
    </header>

    <dialog
        id="numbers-how-it-works"
        x-ref="howItWorks"
        wire:ignore.self
        x-on:click="if ($event.target === $refs.howItWorks) $refs.howItWorks.close()"
        aria-labelledby="numbers-how-title"
        class="m-auto max-h-[90dvh] w-[min(94vw,42rem)] overflow-hidden rounded-3xl border border-line bg-surface p-0 text-txt shadow-lift backdrop:bg-black/55 backdrop:backdrop-blur-sm"
    >
        <div class="flex max-h-[90dvh] flex-col">
            <div class="flex items-start justify-between gap-4 border-b border-line px-5 py-4 sm:px-6">
                <div>
                    <h2 id="numbers-how-title" class="text-lg font-extrabold tracking-tight">How temporary numbers work</h2>
                    <p class="mt-1 text-sm text-muted">A quick guide to choosing a number and receiving a code.</p>
                </div>
                <button type="button" x-on:click="$refs.howItWorks.close()" aria-label="Close" class="grid size-10 shrink-0 place-items-center rounded-xl text-muted transition hover:bg-surface-2 hover:text-txt">
                    <flux:icon.x-mark variant="outline" class="size-5" />
                </button>
            </div>

            <div class="flex min-h-0 flex-col gap-5 overflow-y-auto p-5 sm:p-6">
                <ol class="flex flex-col gap-3">
                    <li class="flex gap-3 rounded-2xl border border-line bg-surface-2/60 p-4">
                        <span class="grid size-8 shrink-0 place-items-center rounded-xl bg-primary-soft text-sm font-extrabold text-primary">1</span>
                        <div>
                            <h3 class="text-sm font-extrabold">Choose a country and app</h3>
                            <p class="mt-1 text-sm leading-relaxed text-muted">Browse the available options. Any price and eligibility details will be shown before you confirm an order.</p>
                        </div>
                    </li>
                    <li class="flex gap-3 rounded-2xl border border-line bg-surface-2/60 p-4">
                        <span class="grid size-8 shrink-0 place-items-center rounded-xl bg-primary-soft text-sm font-extrabold text-primary">2</span>
                        <div>
                            <h3 class="text-sm font-extrabold">Use the number in the app</h3>
                            <p class="mt-1 text-sm leading-relaxed text-muted">Copy your number, enter it in the selected app, and keep an eye on the time remaining for the order.</p>
                        </div>
                    </li>
                    <li class="flex gap-3 rounded-2xl border border-line bg-surface-2/60 p-4">
                        <span class="grid size-8 shrink-0 place-items-center rounded-xl bg-primary-soft text-sm font-extrabold text-primary">3</span>
                        <div>
                            <h3 class="text-sm font-extrabold">Get your code here</h3>
                            <p class="mt-1 text-sm leading-relaxed text-muted">When an SMS arrives, its code appears in your open order. Codes are removed after the retention period.</p>
                        </div>
                    </li>
                </ol>

                <div class="flex flex-col gap-3 rounded-2xl border border-line p-4">
                    <h3 class="flex items-center gap-2 text-sm font-extrabold">
                        <flux:icon.shield-check variant="outline" class="size-5 text-primary" />
                        Good to know
                    </h3>
                    <ul class="flex flex-col gap-2.5 text-sm leading-relaxed text-muted">
                        <li class="flex gap-2.5">
                            <flux:icon.check variant="outline" class="mt-0.5 size-4 shrink-0 text-primary" />
                            If no code arrives in time, the order closes. Refunds follow the rules shown at checkout and are only marked complete once confirmed.
                        </li>
                        <li class="flex gap-2.5">
                            <flux:icon.check variant="outline" class="mt-0.5 size-4 shrink-0 text-primary" />
                            Each number receives one code. If an app blocks a number, try another available country or option.
                        </li>
                        <li class="flex gap-2.5">
                            <flux:icon.check variant="outline" class="mt-0.5 size-4 shrink-0 text-primary" />
                            You can’t cancel an order once it starts. If no code arrives before the window ends, the order closes and the full amount goes back to your wallet.
                        </li>
                        <li>
                            <x-ui.alert variant="warning">
                                <span class="italic">{{ setting_public('services.temporary_numbers.acceptable_use', 'Use numbers for lawful verification only. No fraud, ban evasion or mass account creation. Abuse can close your account.') }}</span>
                            </x-ui.alert>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </dialog>

    @unless ($this->enabled)
        <x-ui.alert variant="warning">
            {{ __('Temporary numbers are switched off right now. You can browse, but nothing can be ordered.') }}
        </x-ui.alert>
    @endunless

    @if ($notice)
        <x-ui.alert variant="brand" role="alert" wire:key="nm-notice">
            {{ $notice }}
            <x-slot:actions>
                <button type="button" wire:click="$set('notice', null)" aria-label="{{ __('Dismiss message') }}">
                    {{ __('Dismiss') }}
                </button>
            </x-slot:actions>
        </x-ui.alert>
    @endif

    @if ($cur && $cur['group'] === 'waiting')
        {{-- Reads our database only. Stops by itself when the order leaves the waiting state. --}}
        <div wire:poll.5s.visible="refreshCurrent" class="sr-only" aria-hidden="true"></div>
    @endif

    <div class="grid gap-5 lg:grid-cols-[minmax(18rem,23rem)_minmax(0,1fr)] lg:items-start">
        <div class="flex flex-col gap-5">
            <section class="rounded-3xl border border-line bg-surface p-4 shadow-soft sm:p-5" aria-labelledby="nm-h1">
                <div class="mb-4 flex items-center gap-3">
                    <span class="grid size-9 shrink-0 place-items-center rounded-xl {{ $country ? 'bg-primary text-primary-foreground' : 'bg-primary-soft text-primary' }}">
                        @if ($country)<flux:icon.check variant="outline" class="size-4" />@else 1 @endif
                    </span>
                    <div class="min-w-0">
                        <h2 id="nm-h1" class="text-base font-extrabold tracking-tight">Choose a country</h2>
                        <p class="mt-0.5 text-xs text-muted">Start by selecting where your number is from.</p>
                    </div>
                </div>

                @if ($country)
                    <div class="flex min-h-14 items-center gap-3 rounded-2xl border border-primary/25 bg-primary-soft px-3 py-2.5">
                        <span class="text-2xl leading-none" aria-hidden="true">{{ $country['flag'] }}</span>
                        <span class="min-w-0 flex-1 truncate text-sm font-extrabold">{{ $country['name'] }}</span>
                        <span class="text-xs font-bold text-muted">{{ $country['dial'] }}</span>
                        <button type="button" class="grid size-9 shrink-0 place-items-center rounded-xl text-muted transition hover:bg-surface hover:text-txt" wire:click="clearCountry" aria-label="Change country">
                            <flux:icon.x-mark variant="outline" class="size-4" />
                        </button>
                    </div>
                @else
                    <div
                        x-data="{
                            q: '',
                            sort: 'popular',
                            get none() {
                                const n = this.q.trim().toLowerCase();
                                return n !== '' && ! [...this.$refs.list.children].some(el => el.dataset.s && el.dataset.s.includes(n));
                            }
                        }"
                    >
                        <div class="relative">
                            <flux:icon.magnifying-glass variant="outline" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-muted" />
                            <input type="search" class="h-11 w-full rounded-xl border border-line bg-surface-2 pl-10 pr-3 text-sm font-semibold outline-none placeholder:text-muted focus:border-primary focus:ring-4 focus:ring-primary/10" x-model="q" maxlength="40" placeholder="Search countries" autocomplete="off" aria-label="Search countries">
                        </div>
                        <div class="mt-3 flex gap-2" role="group" aria-label="Sort countries">
                            <button type="button" class="min-h-9 rounded-full border border-line bg-surface px-3.5 text-xs font-bold text-muted transition hover:text-txt aria-pressed:border-primary aria-pressed:bg-primary-soft aria-pressed:text-primary" :aria-pressed="sort === 'popular'" x-on:click="sort = 'popular'">Popular</button>
                            <button type="button" class="min-h-9 rounded-full border border-line bg-surface px-3.5 text-xs font-bold text-muted transition hover:text-txt aria-pressed:border-primary aria-pressed:bg-primary-soft aria-pressed:text-primary" :aria-pressed="sort === 'az'" x-on:click="sort = 'az'">A–Z</button>
                        </div>
                        <div class="mt-2 flex max-h-72 flex-col gap-1 overflow-y-auto overscroll-contain pr-1" x-ref="list">
                            @foreach ($this->countries as $c)
                                <button
                                    type="button"
                                    wire:key="country-{{ $c['iso'] }}"
                                    class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left transition hover:bg-surface-2 focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary"
                                    data-s="{{ $c['search'] }}"
                                    x-show="q.trim() === '' || $el.dataset.s.includes(q.trim().toLowerCase())"
                                    :style="'order:' + (sort === 'az' ? {{ $c['az'] }} : {{ $c['pop'] }})"
                                    wire:click="pickCountry(@js($c['iso']))"
                                    wire:loading.attr="disabled"
                                    wire:target="pickCountry"
                                >
                                    <span class="w-9 shrink-0 text-center text-2xl leading-none" aria-hidden="true">{{ $c['flag'] }}</span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-bold">{{ $c['name'] }}</span>
                                        <span class="mt-0.5 block text-xs text-muted">{{ $c['dial'] }}</span>
                                    </span>
                                    <flux:icon.chevron-right variant="outline" class="size-4 shrink-0 text-muted" />
                                </button>
                            @endforeach
                        </div>
                        @if (count($this->countries) === 0)
                            <p class="py-4 text-center text-sm font-semibold text-muted">No countries are offered right now.</p>
                        @endif
                        <p class="py-4 text-center text-sm font-semibold text-muted" x-show="none" x-cloak>No country matches your search.</p>
                    </div>
                @endif
            </section>

            <section class="rounded-3xl border border-line bg-surface p-4 shadow-soft sm:p-5" aria-labelledby="nm-h2">
                <div class="mb-4 flex items-center gap-3">
                    <span class="grid size-9 shrink-0 place-items-center rounded-xl {{ $service ? 'bg-primary text-primary-foreground' : 'bg-primary-soft text-primary' }}">
                        @if ($service)<flux:icon.check variant="outline" class="size-4" />@else 2 @endif
                    </span>
                    <div class="min-w-0">
                        <h2 id="nm-h2" class="text-base font-extrabold tracking-tight">Choose an app</h2>
                        <p class="mt-0.5 text-xs text-muted">Select the service you need to verify.</p>
                    </div>
                </div>

                @if (! $country)
                    <div class="rounded-2xl bg-surface-2/70 px-4 py-7 text-center">
                        <span class="mx-auto mb-2 grid size-11 place-items-center rounded-2xl bg-surface text-muted">
                            <flux:icon.globe-alt variant="outline" class="size-5" />
                        </span>
                        <p class="text-sm font-bold">Pick a country first</p>
                        <p class="mt-1 text-xs text-muted">Available apps will appear here.</p>
                    </div>
                @else
                    <div
                        x-data="{
                            q: '',
                            get none() {
                                const n = this.q.trim().toLowerCase();
                                return n !== '' && ! [...this.$refs.apps.children].some(el => el.dataset.s && el.dataset.s.includes(n));
                            }
                        }"
                    >
                        <div class="relative">
                            <flux:icon.magnifying-glass variant="outline" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-muted" />
                            <input type="search" class="h-11 w-full rounded-xl border border-line bg-surface-2 pl-10 pr-3 text-sm font-semibold outline-none placeholder:text-muted focus:border-primary focus:ring-4 focus:ring-primary/10" x-model="q" maxlength="40" placeholder="Search apps" autocomplete="off" aria-label="Search apps">
                        </div>
                        <div class="mt-2 flex max-h-72 flex-col gap-2 overflow-y-auto overscroll-contain pr-1" x-ref="apps">
                            @foreach ($this->services as $s)
                                <button
                                    type="button"
                                    wire:key="service-{{ $s['slug'] }}"
                                    data-s="{{ mb_strtolower($s['name']) }}"
                                    x-show="q.trim() === '' || $el.dataset.s.includes(q.trim().toLowerCase())"
                                    aria-pressed="{{ $serviceSlug === $s['slug'] ? 'true' : 'false' }}"
                                    wire:click="pickService(@js($s['slug']))"
                                    class="flex w-full items-center gap-3 rounded-2xl border px-3 py-3 text-left transition hover:border-primary hover:bg-surface-2 {{ $serviceSlug === $s['slug'] ? 'border-primary bg-primary-soft' : 'border-line bg-surface' }}"
                                >
                                    <x-numbers.service-mark :code="$s['code']" :color="$s['color']" />
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-extrabold">{{ $s['name'] }}</span>
                                        <span class="mt-0.5 block line-clamp-2 text-xs leading-relaxed text-muted">{{ $s['description'] }}</span>
                                    </span>
                                    @if ($s['restricted'])
                                        <x-numbers.status-chip label="Extra checks" tone="a" class="shrink-0" />
                                    @endif
                                </button>
                            @endforeach
                        </div>
                        @if (count($this->services) === 0)
                            <p class="py-4 text-center text-sm font-semibold text-muted">No apps are available right now.</p>
                        @endif
                        <p class="py-4 text-center text-sm font-semibold text-muted" x-show="none" x-cloak>No app matches your search.</p>
                    </div>
                @endif
            </section>
        </div>

        <div class="flex min-w-0 flex-col gap-5">
            @if ($cur)
                <section class="rounded-3xl border border-primary/30 bg-surface p-4 shadow-soft sm:p-6" wire:key="now-{{ $cur['id'] }}" aria-label="Your number">
                    <div class="flex flex-wrap items-center gap-3">
                        <x-numbers.service-mark :code="$cur['service_code']" :color="$cur['tone']" :flag="$cur['flag']" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-extrabold">{{ $cur['service'] }}@if ($cur['country']) · {{ $cur['country'] }}@endif</p>
                            <p class="mt-0.5 text-xs font-semibold text-muted">Order {{ $cur['reference'] }} · {{ $cur['price'] }}</p>
                        </div>
                        <x-numbers.status-chip :label="$cur['label']" :tone="$cur['chip']" />
                    </div>

                    <div class="mt-5 flex flex-wrap items-center gap-3">
                        <div class="min-w-0 flex-1 break-all font-mono text-2xl font-extrabold tracking-tight sm:text-3xl">{{ $cur['number'] ?? $cur['masked'] }}</div>
                        @if ($cur['number'])
                            <x-numbers.copy-button :value="preg_replace('/[^\d+]/', '', $cur['number'])" label="Copy number" aria-label="Copy number" />
                        @endif
                    </div>

                    <div class="mt-5 rounded-2xl bg-surface-2 p-4 sm:p-5">
                        @if ($cur['group'] === 'waiting')
                            @if ($cur['expires_at'])
                                <p class="flex items-center gap-2 text-sm font-semibold text-muted">
                                    <span class="size-2 animate-pulse rounded-full bg-warning" aria-hidden="true"></span>
                                    Waiting for your SMS. Enter this number in {{ $cur['service'] }} now.
                                </p>
                                <x-numbers.countdown wire:key="cd-{{ $cur['id'] }}" :expires-at="$cur['expires_at']" :server-now="$cur['server_now']" :total="$cur['total']" />
                            @else
                                <p class="flex items-center gap-2 text-sm font-semibold text-muted">
                                    <span class="size-2 animate-pulse rounded-full bg-warning" aria-hidden="true"></span>
                                    Getting your number. This usually takes a few seconds.
                                </p>
                            @endif
                        @elseif ($cur['group'] === 'received')
                            @if ($cur['code'])
                                <p class="text-sm font-extrabold text-primary">Code received</p>
                                <div class="mt-3 flex flex-wrap gap-2" aria-live="polite" aria-label="Verification code">
                                    @foreach (mb_str_split($cur['code']) as $digit)
                                        <span class="grid size-12 place-items-center rounded-xl border border-primary/30 bg-surface font-mono text-xl font-extrabold">{{ $digit }}</span>
                                    @endforeach
                                </div>
                                <div class="mt-4 flex flex-wrap gap-2">
                                    <x-numbers.copy-button :value="$cur['code']" label="Copy code" :primary="true" />
                                    <button type="button" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-line bg-surface px-4 text-sm font-bold transition hover:border-primary hover:bg-surface-2" wire:click="closeOrder">Get another number</button>
                                </div>
                                <p class="mt-3 text-xs text-muted">Codes are deleted after a short time.</p>
                            @else
                                <p class="text-sm leading-relaxed text-muted">A code arrived for this order. It has been removed after the retention period.</p>
                            @endif
                        @elseif ($cur['group'] === 'review')
                            <p class="text-sm font-extrabold">This order is being reviewed.</p>
                            <p class="mt-1 text-sm text-muted">Our team will update it shortly. You will get a notification.</p>
                        @else
                            <p class="text-sm font-extrabold">This order is closed.</p>
                            @if ($cur['refund'])
                                <p class="mt-1 text-sm text-muted">Refund status: {{ $cur['refund'] }}.</p>
                            @endif
                            <button type="button" class="mt-4 inline-flex min-h-11 items-center justify-center rounded-xl bg-primary px-4 text-sm font-extrabold text-primary-foreground transition hover:bg-primary-hover" wire:click="closeOrder">Try another number</button>
                        @endif
                    </div>

                    @if ($cur['group'] === 'waiting')
                        <div class="mt-4 grid gap-2 sm:grid-cols-3">
                            <div class="rounded-xl border border-line bg-surface px-3 py-2.5 text-xs text-muted"><span class="block font-extrabold text-txt">1. Copy</span>the number</div>
                            <div class="rounded-xl border border-line bg-surface px-3 py-2.5 text-xs text-muted"><span class="block font-extrabold text-txt">2. Enter it</span>in {{ $cur['service'] }}</div>
                            <div class="rounded-xl border border-line bg-surface px-3 py-2.5 text-xs text-muted"><span class="block font-extrabold text-txt">3. Get the code</span>right here</div>
                        </div>
                        <div class="mt-4">
                            <button type="button" x-on:click="toggleSound()" :aria-pressed="sound" class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-line bg-surface px-3.5 text-xs font-bold text-muted transition hover:border-primary hover:text-txt">
                                <span x-show="sound"><flux:icon.bell variant="outline" class="size-4" /></span>
                                <span x-show="! sound" x-cloak><flux:icon.bell-slash variant="outline" class="size-4" /></span>
                                <span x-text="sound ? 'Sound on' : 'Sound off'">Sound on</span>
                            </button>
                        </div>
                    @endif
                </section>
            @endif

            <section class="rounded-3xl border border-line bg-surface p-4 shadow-soft sm:p-5" aria-live="polite">
                @if (! $country || ! $service)
                    <x-ui.empty-state icon="tag" title="Pick a country and an app" text="Available prices and options will appear here once you make your selections." compact />
                @else
                    <div class="flex items-center gap-3">
                        <x-numbers.service-mark :code="$service['code']" :color="$service['color']" :flag="$country['flag']" />
                        <div class="min-w-0">
                            <h2 class="truncate text-base font-extrabold tracking-tight">{{ $service['name'] }} numbers in {{ $country['name'] }}</h2>
                            <p class="mt-1 text-xs text-muted">Prices are shown before you pay.</p>
                        </div>
                    </div>

                    @if ($restriction === $blockedType)
                        <div class="mt-4">
                            <x-ui.alert variant="danger" :title="__('Not available')">
                                {{ $service['name'] }} numbers are not offered in {{ $country['name'] }}.
                            </x-ui.alert>
                        </div>
                    @elseif (! $this->enabled)
                        <div class="mt-4">
                            <x-ui.alert variant="warning" :title="__('Switched off')">
                                {{ __('Temporary numbers can’t be ordered right now.') }}
                            </x-ui.alert>
                        </div>
                    @else
                        @if ($restriction)
                            <div class="mt-4">
                                <x-ui.alert variant="warning">
                                    {{ $restriction === \App\Enums\NumberRestrictionType::KycRequired ? 'Identity verification is required for this combination.' : 'Orders for this combination are reviewed by our team.' }}
                                </x-ui.alert>
                            </div>
                        @endif
                        @forelse ($this->offers as $offer)
                            @php
                                $isBestPrice = in_array('Best price', $offer['tags'], true);
                            @endphp
                            <article
                                class="mt-4 flex flex-col gap-4 rounded-2xl border p-4 transition sm:flex-row sm:items-center sm:justify-between {{ $isBestPrice ? 'border-primary/40 bg-primary-soft/30' : 'border-line bg-surface' }}"
                                wire:key="offer-{{ $offer['id'] }}"
                            >
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-sm font-extrabold tracking-tight">{{ $offer['operator'] ?? 'Any carrier' }}</h3>
                                        @foreach ($offer['tags'] as $tag)
                                            <span class="inline-flex items-center rounded-full bg-primary-soft px-2.5 py-1 text-[10px] font-extrabold text-primary-ink">{{ $tag }}</span>
                                        @endforeach
                                    </div>

                                    <div class="mt-3 flex flex-wrap gap-2">
                                        @if ($offer['success'] !== null)
                                            <span class="inline-flex items-center rounded-lg bg-surface-2 px-2.5 py-1.5 text-xs font-semibold text-muted">{{ $offer['success'] }}% success</span>
                                        @endif
                                        @if ($offer['stock'] !== null)
                                            <span class="inline-flex items-center rounded-lg bg-surface-2 px-2.5 py-1.5 text-xs font-semibold text-muted">{{ number_format($offer['stock']) }} available</span>
                                        @endif
                                        <span class="inline-flex items-center rounded-lg bg-surface-2 px-2.5 py-1.5 text-xs font-semibold text-muted">{{ $offer['window_minutes'] }} min window</span>
                                        @if ($offer['retry'])
                                            <span class="inline-flex items-center rounded-lg bg-info-soft px-2.5 py-1.5 text-xs font-semibold text-info-ink">Extra SMS possible</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex items-center justify-between gap-4 border-t border-line/70 pt-3 sm:flex-col sm:items-end sm:border-t-0 sm:pt-0">
                                    <span class="text-lg font-extrabold tabular-nums text-txt">{{ $offer['price'] }}</span>
                                                                        <div x-data="{
                                            armed: false,
                                            timer: null,
                                            key: '',
                                            mk() { return (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : (Date.now().toString(36) + Math.random().toString(36).slice(2) + Math.random().toString(36).slice(2) + 'xxxxxxxxxxxxxxxx'); },
                                            go() {
                                                if (! this.armed) { this.armed = true; this.timer = setTimeout(() => this.armed = false, 6000); return; }
                                                clearTimeout(this.timer); this.armed = false;
                                                $wire.buy(@js($offer['id']), @js($offer['amount']), this.key);
                                                this.key = this.mk();
                                            }
                                         }"
                                         x-init="key = mk()">
                                        <button type="button" class="nm-btn p" x-on:click="go()" wire:loading.attr="disabled" wire:target="buy">
                                            <span x-text="armed ? @js('Confirm and pay '.$offer['price']) : 'Get number'">Get number</span>
                                        </button>
                                    </div>
                                </div>
                            </article>
                        @empty
                            <x-ui.empty-state
                                icon="clock"
                                title="No numbers available right now"
                                text="Try another country or app. Nothing has been charged."
                                compact
                                class="mt-4"
                            />
                        @endforelse
                    @endif
                @endif
            </section>

            <section class="rounded-3xl border border-line bg-surface p-4 shadow-soft sm:p-5" aria-label="My orders">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-lg font-extrabold tracking-tight">My orders</h2>
                        <p class="mt-0.5 text-xs text-muted">Updates when an SMS arrives.</p>
                    </div>
                    <div class="relative w-full sm:max-w-xs">
                        <flux:icon.magnifying-glass variant="outline" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-muted" />
                        <input type="search" class="h-10 w-full rounded-xl border border-line bg-surface-2 pl-10 pr-3 text-sm font-semibold outline-none placeholder:text-muted focus:border-primary focus:ring-4 focus:ring-primary/10" wire:model.live.debounce.500ms="orderSearch" maxlength="32" placeholder="Search by reference" autocomplete="off" aria-label="Search orders">
                    </div>
                </div>

                <div class="mt-4 flex gap-2 overflow-x-auto pb-1" role="group" aria-label="Order filter">
                    @foreach (['all' => 'All', 'active' => 'Active', 'completed' => 'Completed', 'closed' => 'Closed'] as $key => $label)
                        <button
                            type="button"
                            class="inline-flex min-h-9 shrink-0 items-center gap-1.5 rounded-xl border border-line bg-surface px-3 text-xs font-bold text-muted transition hover:border-primary hover:text-txt aria-pressed:border-primary aria-pressed:bg-primary-soft aria-pressed:text-primary"
                            wire:click="$set('tab', @js($key))"
                            aria-pressed="{{ $tab === $key ? 'true' : 'false' }}"
                        >
                            {{ $label }}
                            <span class="rounded-full bg-surface-2 px-1.5 py-0.5 text-[10px] tabular-nums">{{ $counts[$key] }}</span>
                        </button>
                    @endforeach
                </div>

                @forelse ($orders as $o)
                    <article class="mt-3 grid grid-cols-[auto_minmax(0,1fr)] items-center gap-3 rounded-2xl border border-line bg-surface px-3 py-3 transition hover:border-primary/40 sm:grid-cols-[auto_minmax(0,1fr)_auto] {{ $currentId === $o['id'] ? 'border-primary/50 bg-primary-soft/40' : '' }}" wire:key="order-{{ $o['id'] }}">
                        <x-numbers.service-mark :code="$o['service_code']" :color="$o['tone']" :flag="$o['flag']" />
                        <div class="min-w-0">
                            <div class="break-all font-mono text-sm font-extrabold">{{ $o['masked'] }}</div>
                            <div class="mt-1 truncate text-xs text-muted">{{ $o['service'] }}@if ($o['country']) · {{ $o['country'] }}@endif · {{ $o['price'] }}</div>
                        </div>
                        <div class="col-span-2 flex items-center justify-between gap-3 sm:col-span-1 sm:justify-end">
                            <div class="min-w-0">
                                <x-numbers.status-chip :label="$o['label']" :tone="$o['chip']" />
                                <div class="mt-1 text-xs text-muted">{{ $o['ago'] }}</div>
                            </div>
                            <button type="button" class="inline-flex min-h-9 shrink-0 items-center justify-center rounded-xl border border-line bg-surface px-3.5 text-xs font-extrabold transition hover:border-primary hover:text-primary" wire:click="openOrder({{ $o['id'] }})">Open</button>
                        </div>
                    </article>
                @empty
                    <x-ui.empty-state icon="inbox" title="No orders here" text="Numbers you buy show up here." compact class="mt-3" />
                @endforelse

                @if (! $orders->onFirstPage() || $orders->hasMorePages())
                    <div class="mt-4 flex justify-between gap-3">
                        <button type="button" class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-xl border border-line bg-surface px-3.5 text-xs font-bold transition hover:border-primary disabled:cursor-not-allowed disabled:opacity-50" wire:click="previousPage" @disabled($orders->onFirstPage())>
                            <flux:icon.chevron-left variant="outline" class="size-4" />Previous
                        </button>
                        <button type="button" class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-xl border border-line bg-surface px-3.5 text-xs font-bold transition hover:border-primary disabled:cursor-not-allowed disabled:opacity-50" wire:click="nextPage" @disabled(! $orders->hasMorePages())>
                            Next<flux:icon.chevron-right variant="outline" class="size-4" />
                        </button>
                    </div>
                @endif
            </section>
        </div>
    </div>
</div>
