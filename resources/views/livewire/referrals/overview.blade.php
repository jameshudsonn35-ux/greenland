@php
    use App\Enums\ReferralQualificationType;

    $program = $overview->program;
    $code = $overview->code;
    $stats = $overview->stats;
    $targets = 'filter,switchFilter,gotoPage,nextPage,previousPage,setPage';

    $money = fn (array $list) => collect($list)->map(fn ($amount) => $amount->format())->implode(' + ');
    $events = collect(ReferralQualificationType::cases())->filter(fn ($type) => $program->pays($type))->values();
    $eventText = $events->map(fn ($type) => $type->programLabel())->implode(__(' or '));

    if ($program->pays(ReferralQualificationType::FirstCompletedOrder)) {
        $headline = __('Earn :amount when a friend completes their first order.', ['amount' => $program->orderReward->format()]);
    } elseif ($program->pays(ReferralQualificationType::SellerVerified)) {
        $headline = __('Earn :amount when a friend becomes a verified seller.', ['amount' => $program->sellerReward->format()]);
    } else {
        $headline = __('Invite friends to :app.', ['app' => config('app.name', 'Greenland')]);
    }

    $holdText = $program->holdDays > 0
        ? __('Rewards are held for :days days so refunds can settle, then paid into your wallet.', ['days' => $program->holdDays])
        : __('Rewards are paid into your wallet once the activity is confirmed.');

    $steps = [
        ['title' => __('Share your link'), 'text' => __('Send your link or code to friends, followers or customers.')],
        ['title' => __('They sign up'), 'text' => __('They create a free account within :days days of opening your link.', ['days' => $program->attributionDays])],
        ['title' => __('They take part'), 'text' => $eventText !== ''
            ? __('You earn when they reach a qualifying step: :events.', ['events' => $eventText])
            : __('Rewards are tied to confirmed activity on their account.')],
        ['title' => __('You get paid'), 'text' => $holdText],
    ];
@endphp

<div class="space-y-6 lg:space-y-7">

    {{-- ───────── Header ───────── --}}
    <div>
        <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">{{ __('Refer & Earn') }}</h1>
        <p class="mt-1 text-sm text-muted">{{ __('Invite friends and earn rewards when they take part on :app.', ['app' => config('app.name', 'Greenland')]) }}</p>
    </div>

    @unless ($program->enabled)
        <div role="status" aria-labelledby="ref-paused-title" class="relative isolate overflow-hidden rounded-2xl border border-warning/20 bg-gradient-to-br from-surface via-surface to-warning-soft/50 p-5 shadow-soft sm:p-6">
            <span aria-hidden="true" class="pointer-events-none absolute -right-12 -top-20 size-56 rounded-full border border-warning/15"></span>
            <span aria-hidden="true" class="pointer-events-none absolute -right-6 -top-14 size-44 rounded-full border border-warning/15"></span>
            <span aria-hidden="true" class="pointer-events-none absolute right-0 -top-8 size-32 rounded-full border border-warning/15"></span>

            <div class="relative flex items-start gap-4">
                <span class="grid size-11 shrink-0 place-items-center rounded-2xl border border-warning/20 bg-warning-soft text-warning-ink">
                    <flux:icon.pause-circle class="size-5" />
                </span>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                        <h2 id="ref-paused-title" class="text-sm font-bold tracking-tight text-txt sm:text-base">{{ __('The referral programme is paused.') }}</h2>
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-warning/20 bg-warning-soft/80 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-warning-ink">
                            <span class="size-1.5 rounded-full bg-warning"></span>
                            {{ __('Paused') }}
                        </span>
                    </div>
                    <p class="mt-1.5 max-w-3xl text-sm leading-relaxed text-muted">{{ __('New sign-ups through your link are not being counted right now. Your earnings and history stay available below.') }}</p>
                </div>
            </div>
        </div>
    @endunless

    {{-- ───────── Hero: link, code and sharing ───────── --}}
    @if ($program->enabled)
        <section
            aria-labelledby="ref-hero-title"
            data-message="{{ $overview->shareMessage }}"
            class="relative isolate overflow-hidden rounded-[2rem] bg-gradient-to-br from-primary-deep via-primary to-primary-hover text-white shadow-soft"
            x-data="{
                copied: null,
                timer: null,
                canShare: typeof navigator.share === 'function',
                async copy(text, key) {
                    try {
                        await navigator.clipboard.writeText(text);
                        this.copied = key;
                    } catch (e) {
                        this.$refs.link?.select();
                        this.copied = 'failed';
                    }
                    clearTimeout(this.timer);
                    this.timer = setTimeout(() => { this.copied = null; }, 2400);
                },
                async share() {
                    try {
                        await navigator.share({ title: document.title, text: this.$el.dataset.message, url: this.$refs.link.value });
                    } catch (e) {}
                },
            }"
        >
            <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
                <div class="absolute -right-48 top-1/2 size-[28rem] -translate-y-1/2 rounded-full border border-white/10">
                    <div class="absolute inset-8 rounded-full border border-white/10"></div>
                    <div class="absolute inset-16 rounded-full border border-white/10"></div>
                    <div class="absolute inset-24 rounded-full border border-white/10"></div>
                </div>
                <div class="absolute -right-20 -top-32 size-80 rounded-full bg-white/10 blur-3xl"></div>
                <div class="absolute -bottom-36 left-1/3 size-72 rounded-full bg-emerald-300/10 blur-3xl"></div>
            </div>

            <div class="relative grid gap-6 p-5 sm:p-8 lg:grid-cols-5 lg:gap-8">

                <div class="lg:col-span-3">
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[11px] font-bold text-white/85">
                        <flux:icon.gift class="size-3.5" /> {{ __('Refer & earn') }}
                    </span>

                    <h2 id="ref-hero-title" class="mt-3 text-balance text-2xl font-extrabold leading-tight tracking-tight sm:text-3xl">{{ $headline }}</h2>
                    <p class="mt-2 max-w-xl text-sm leading-relaxed text-white/75">{{ __('Share your link. We track every sign-up and reward you once their activity is confirmed.') }}</p>

                    @if ($code)
                        <div class="mt-6">
                            <label for="ref-link" class="mb-2 block text-[11px] font-bold uppercase tracking-wider text-white/70">{{ __('Your referral link') }}</label>

                            <div class="flex flex-col gap-2 sm:flex-row">
                                <input
                                    id="ref-link"
                                    x-ref="link"
                                    type="text"
                                    readonly
                                    value="{{ $overview->link }}"
                                    x-on:focus="$el.select()"
                                    class="h-12 min-w-0 flex-1 rounded-xl border border-white/20 bg-white/10 px-3.5 font-mono text-xs text-white outline-none focus:border-white/40 focus:ring-2 focus:ring-white/20"
                                >
                                <button
                                    type="button"
                                    x-on:click="copy($refs.link.value, 'link')"
                                    class="inline-flex h-12 shrink-0 items-center justify-center gap-2 rounded-xl bg-white px-5 text-sm font-semibold text-primary-deep transition hover:bg-white/90"
                                >
                                    <flux:icon.clipboard-document class="size-4" />
                                    <span x-show="copied !== 'link'">{{ __('Copy link') }}</span>
                                    <span x-show="copied === 'link'" x-cloak>{{ __('Copied!') }}</span>
                                </button>
                            </div>

                            <p x-show="copied === 'failed'" x-cloak class="mt-2 text-xs text-warning-ink">{{ __('Press Ctrl+C (or ⌘C) to copy the selected link.') }}</p>
                            <span class="sr-only" role="status"><span x-show="copied === 'link' || copied === 'code'" x-cloak>{{ __('Copied to clipboard') }}</span></span>
                        </div>

                        <div class="mt-4 flex flex-wrap gap-2">
                            <button type="button" x-show="canShare" x-cloak x-on:click="share()" class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-3.5 py-2 text-xs font-semibold text-white transition hover:border-white/40 hover:bg-white/15">
                                <flux:icon.arrow-up-on-square class="size-4" /> {{ __('Share…') }}
                            </button>
                            <a href="{{ $overview->shareUrls['whatsapp'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center rounded-xl border border-white/20 bg-white/10 px-3.5 py-2 text-xs font-semibold text-white transition hover:border-white/40 hover:bg-white/15">WhatsApp</a>
                            <a href="{{ $overview->shareUrls['telegram'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center rounded-xl border border-white/20 bg-white/10 px-3.5 py-2 text-xs font-semibold text-white transition hover:border-white/40 hover:bg-white/15">Telegram</a>
                            <a href="{{ $overview->shareUrls['x'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center rounded-xl border border-white/20 bg-white/10 px-3.5 py-2 text-xs font-semibold text-white transition hover:border-white/40 hover:bg-white/15">X</a>
                            <a href="{{ $overview->shareUrls['email'] }}" class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-3.5 py-2 text-xs font-semibold text-white transition hover:border-white/40 hover:bg-white/15"><flux:icon.envelope class="size-4" /> {{ __('Email') }}</a>
                        </div>

                        <div class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-white/70">
                            <span>{{ __('Or share your code') }}</span>
                            <button
                                type="button"
                                x-ref="code"
                                data-code="{{ $code->code }}"
                                x-on:click="copy($refs.code.dataset.code, 'code')"
                                class="inline-flex items-center gap-2 rounded-lg border border-dashed border-white/40 bg-white/10 px-3 py-1.5 font-mono text-sm font-bold tracking-widest text-white transition hover:border-white/70"
                                aria-label="{{ __('Copy referral code :code', ['code' => $code->code]) }}"
                            >
                                {{ $code->code }}
                                <flux:icon.clipboard-document x-show="copied !== 'code'" class="size-3.5" />
                                <flux:icon.check x-show="copied === 'code'" x-cloak class="size-3.5" />
                            </button>
                            <span>
                                {{ $code->maxUses !== null
                                    ? __(':used of :max uses', ['used' => $code->usesCount, 'max' => $code->maxUses])
                                    : trans_choice('{0} Not used yet|{1} Used once|[2,*] Used :count times', $code->usesCount) }}
                            </span>
                            @if ($code->expiresAt)
                                <span>{{ __('Expires :date', ['date' => $code->expiresAt->format('M j, Y')]) }}</span>
                            @endif
                        </div>
                    @else
                        <div class="mt-6 rounded-2xl border border-dashed border-line bg-surface/70 p-5">
                            <p class="text-sm font-semibold">{{ __('You do not have a referral link yet.') }}</p>
                            <p class="mt-1 text-xs text-muted">{{ __('Create one to start inviting friends. It takes a second and you can share it anywhere.') }}</p>
                            <flux:button variant="primary" icon="link" class="mt-4" wire:click="createCode" wire:loading.attr="disabled" wire:target="createCode">
                                {{ __('Create my referral link') }}
                            </flux:button>
                        </div>
                    @endif

                    @error('code')
                        <p class="mt-3 text-xs text-danger-ink" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                {{-- What you earn --}}
                <div class="lg:col-span-2">
                    <div class="h-full rounded-2xl border border-white/15 bg-white/10 p-5 backdrop-blur-sm">
                        <h3 class="text-[11px] font-bold uppercase tracking-wider text-white/65">{{ __('What you earn') }}</h3>

                        @if ($events->isNotEmpty())
                            <ul class="mt-4 space-y-3">
                                @foreach ($events as $type)
                                    <li class="flex items-center gap-3">
                                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white/10 text-white">
                                            <flux:icon :name="$type->icon()" class="size-5" />
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-sm font-semibold">{{ $type->title() }}</p>
                                            <p class="text-xs text-white/60">{{ __('Per friend') }}</p>
                                        </div>
                                        <span class="text-base font-extrabold tabular-nums text-white">{{ $program->rewardFor($type)->format() }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="mt-4 text-sm text-white/70">{{ __('Reward amounts have not been set up yet.') }}</p>
                        @endif

                        <p class="mt-4 flex items-start gap-1.5 text-[11px] leading-relaxed text-white/70">
                            <flux:icon.clock class="mt-px size-3.5 shrink-0" />{{ $holdText }}
                        </p>

                        @if ($program->hasCap())
                            <div class="mt-4 border-t border-white/15 pt-4">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-white/70">{{ __('Reward limit') }}</span>
                                    <span class="font-semibold tabular-nums">{{ min($stats->rewardsCounted, $program->maxRewards) }} / {{ $program->maxRewards }}</span>
                                </div>
                                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-white/15">
                                    <div class="h-full rounded-full bg-white" style="width: {{ min(100, (int) round($stats->rewardsCounted / $program->maxRewards * 100)) }}%"></div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- ───────── Totals ───────── --}}
    <section class="grid grid-cols-2 gap-3 lg:grid-cols-4" aria-label="{{ __('Totals') }}">
        <x-wallet.stat :label="__('Friends joined')" :value="number_format($stats->joined)" icon="users" tone="info" />
        <x-wallet.stat :label="__('Qualified')" :value="number_format($stats->qualified)" icon="check-badge" tone="primary" />
        <x-wallet.stat :label="__('Rewards paid')" :value="$money($stats->earned)" icon="banknotes" tone="violet" />
        <x-wallet.stat :label="__('Pending rewards')" :value="$money($stats->pending)" icon="clock" tone="warning" />
    </section>

    <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1.6fr)_minmax(18rem,1fr)]">

    {{-- ───────── How it works ───────── --}}
    <section class="order-2 rounded-3xl border border-line bg-surface p-5 sm:p-6 lg:col-start-2 lg:row-start-1" aria-labelledby="ref-how-title">
        <h2 id="ref-how-title" class="text-lg font-extrabold tracking-tight">{{ __('How it works') }}</h2>

        <ol class="mt-5 space-y-4">
            @foreach ($steps as $i => $step)
                <li class="flex gap-3.5">
                    <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-primary-soft text-primary-ink">
                        <span class="text-xs font-extrabold">{{ $i + 1 }}</span>
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-bold">{{ $step['title'] }}</p>
                        <p class="mt-1 text-xs leading-relaxed text-muted">{{ $step['text'] }}</p>
                    </div>
                </li>
            @endforeach
        </ol>

        <ul class="mt-5 space-y-3 border-t border-line pt-4 text-[11px] leading-relaxed text-muted">
            <li class="flex gap-2"><flux:icon.shield-check class="mt-px size-3.5 shrink-0" />{{ __('Self-referrals, duplicate accounts and test activity do not qualify.') }}</li>
            <li class="flex gap-2"><flux:icon.arrow-uturn-left class="mt-px size-3.5 shrink-0" />{{ __('If a qualifying order is refunded or reversed, its reward is taken back.') }}</li>
            <li class="flex gap-2"><flux:icon.eye-slash class="mt-px size-3.5 shrink-0" />{{ __('You only see a friend’s first name and last initial.') }}</li>
        </ul>
    </section>

    {{-- ───────── History ───────── --}}
    <section class="order-1 min-w-0 lg:col-start-1 lg:row-start-1" aria-label="{{ __('Referral history') }}">
        <div class="mb-4">
            <h2 class="text-lg font-extrabold tracking-tight">{{ __('Referral history') }}</h2>
            <p class="mt-0.5 text-xs text-muted">{{ __('Everyone who signed up with your link, and what you earned from them.') }}</p>
        </div>

        <div class="no-scrollbar -mx-1 mb-4 overflow-x-auto px-1">
            <div class="inline-flex items-center gap-1 rounded-xl border border-line bg-surface-2 p-1" role="group" aria-label="{{ __('Filter referrals') }}">
                @foreach ($filters as $option)
                    <button
                        type="button"
                        wire:key="rf-{{ $option->value }}"
                        wire:click="switchFilter('{{ $option->value }}')"
                        aria-pressed="{{ $activeFilter === $option ? 'true' : 'false' }}"
                        @class([
                            'whitespace-nowrap rounded-lg px-3.5 py-2 text-xs font-bold transition',
                            'bg-surface text-txt shadow-sm' => $activeFilter === $option,
                            'text-muted hover:text-txt' => $activeFilter !== $option,
                        ])
                    >{{ $option->label() }}</button>
                @endforeach
            </div>
        </div>

        {{-- Loading skeleton --}}
        <div wire:loading.delay.short wire:target="{{ $targets }}" class="w-full space-y-2.5" aria-hidden="true">
            @for ($i = 0; $i < 4; $i++)
                <div class="flex items-center gap-4 rounded-2xl border border-line bg-surface p-4">
                    <div class="skeleton size-11 rounded-full"></div>
                    <div class="flex-1 space-y-2">
                        <div class="skeleton h-3 w-1/3 rounded"></div>
                        <div class="skeleton h-2.5 w-1/2 rounded"></div>
                    </div>
                    <div class="skeleton h-4 w-16 rounded"></div>
                </div>
            @endfor
        </div>

        <div wire:loading.remove.delay.short wire:target="{{ $targets }}">
            @if ($history->isEmpty() && $activeFilter === \App\Enums\ReferralFilter::All)
                <div class="rounded-2xl border border-line bg-surface px-6 py-14 text-center">
                    <span class="mx-auto mb-4 grid size-16 place-items-center rounded-2xl bg-surface-2 text-muted"><flux:icon.users class="size-8" /></span>
                    <h3 class="text-base font-bold">{{ __('No referrals yet') }}</h3>
                    <p class="mx-auto mt-1.5 max-w-md text-sm text-muted">{{ __('When someone signs up with your link, they will show up here with their progress and your reward.') }}</p>
                </div>
            @elseif ($history->isEmpty())
                <div class="rounded-2xl border border-line bg-surface px-6 py-12 text-center">
                    <span class="mx-auto mb-4 grid size-14 place-items-center rounded-2xl bg-surface-2 text-muted"><flux:icon.magnifying-glass class="size-7" /></span>
                    <h3 class="text-base font-bold">{{ __('Nothing matches this filter') }}</h3>
                    <flux:button size="sm" class="mt-4" wire:click="switchFilter('all')">{{ __('Show everyone') }}</flux:button>
                </div>
            @else
                <div class="space-y-2.5">
                    @foreach ($history as $row)
                        <x-referrals.row :row="$row" wire:key="ref-{{ $row->id }}" />
                    @endforeach
                </div>

                @if ($history->hasPages())
                    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
                        <p class="text-xs text-muted">
                            {{ __('Showing :from–:to of :total', ['from' => $history->firstItem(), 'to' => $history->lastItem(), 'total' => $history->total()]) }}
                        </p>
                        <div class="flex gap-2">
                            <flux:button size="sm" icon="chevron-left" wire:click="previousPage" :disabled="$history->onFirstPage()">{{ __('Previous') }}</flux:button>
                            <flux:button size="sm" icon:trailing="chevron-right" wire:click="nextPage" :disabled="! $history->hasMorePages()">{{ __('Next') }}</flux:button>
                        </div>
                    </div>
                @endif
            @endif
        </div>
    </section>

    </div>
</div>