@php($st = \App\Support\Boost\OrderPresenter::status($o->status, $o->attempt_state))
@php($pct = \App\Support\Boost\OrderPresenter::progress($delivered, (int) $o->quantity))
<div class="mx-auto w-full max-w-4xl space-y-6" @if ($live) wire:poll.30s @endif>
    <a href="{{ route('boost.orders') }}" wire:navigate class="inline-flex items-center gap-1.5 text-sm font-semibold text-muted hover:text-txt">
        <x-lucide-arrow-left class="size-4" /> {{ __('All orders') }}
    </a>

    <header class="rounded-3xl border border-line bg-surface p-5 shadow-soft">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="font-mono text-[11px] text-muted">#{{ $o->order_number }} · {{ \Illuminate\Support\Carbon::parse($o->created_at)->format('M j, Y H:i') }}</p>
                <h1 class="mt-1 text-xl font-extrabold tracking-tight text-txt">{{ $o->title_snapshot }}</h1>
                <p class="mt-1 break-all text-xs text-muted">
                    <a href="{{ $o->target }}" target="_blank" rel="noopener noreferrer nofollow" class="underline decoration-line underline-offset-2 hover:text-txt">{{ $o->target }}</a>
                </p>
            </div>
            <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold {{ \App\Support\Boost\OrderPresenter::toneClass($st['tone']) }}">{{ $st['label'] }}</span>
        </div>
        @if ($st['hint'])
            <p class="mt-3 text-sm text-muted">{{ $st['hint'] }}</p>
        @endif

        <div class="mt-5">
            <div class="mb-1.5 flex justify-between text-xs"><span class="font-semibold text-txt">{{ __('Delivered') }}</span><span class="text-muted">{{ number_format($delivered) }} / {{ number_format((int) $o->quantity) }}</span></div>
            <div class="h-2 overflow-hidden rounded-full bg-line/50" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $pct }}">
                <div class="h-full rounded-full bg-primary transition-all" style="width: {{ $pct }}%"></div>
            </div>
        </div>
    </header>

    @if ($notice)
        <p class="rounded-2xl bg-emerald-500/10 p-4 text-sm text-emerald-700 dark:text-emerald-400" role="status">{{ $notice }}</p>
    @endif
    @if ($error)
        <p class="rounded-2xl bg-red-500/10 p-4 text-sm text-red-600 dark:text-red-400" role="alert">{{ $error }}</p>
    @endif

    <div class="grid gap-6 md:grid-cols-2">
        <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft">
            <h2 class="mb-3 text-sm font-extrabold text-txt">{{ __('Payment') }}</h2>
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-muted">{{ __('Order total') }}</dt><dd class="font-semibold text-txt">{{ \App\Support\Marketplace\MoneyFormatter::format(\App\Support\Marketplace\MoneyMath::normalize($o->total), $o->currency_code) }}</dd></div>
                @if ($settled)
                    <div class="flex justify-between"><dt class="text-muted">{{ __('Charged') }}</dt><dd class="font-semibold text-txt">{{ \App\Support\Marketplace\MoneyFormatter::format($settled['charged'], $o->currency_code) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">{{ __('Returned to wallet') }}</dt><dd class="font-semibold text-txt">{{ \App\Support\Marketplace\MoneyFormatter::format($settled['refunded'], $o->currency_code) }}</dd></div>
                @elseif ($live)
                    <p class="text-xs text-muted">{{ __('The full amount is held. You are charged only for what is delivered.') }}</p>
                @endif
            </dl>
        </section>

        <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft">
            <h2 class="mb-3 text-sm font-extrabold text-txt">{{ __('Actions') }}</h2>
            <div class="space-y-2.5">
                @if ($cancelOpen)
                    <button type="button" wire:click="cancelOrder" wire:confirm="{{ __('Request cancellation? Anything not delivered will be returned to your wallet.') }}" wire:loading.attr="disabled"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-line px-4 py-2.5 text-sm font-bold text-txt hover:border-red-500/50 disabled:opacity-50"><x-lucide-x class="size-4" /> {{ __('Cancel order') }}</button>
                @elseif ($cancelRequested && $live)
                    <p class="text-sm text-muted">{{ __('Cancellation requested. We will update this order when the provider confirms.') }}</p>
                @endif

                @if ($refillOpen)
                    <button type="button" wire:click="requestRefill" wire:loading.attr="disabled"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-line px-4 py-2.5 text-sm font-bold text-txt hover:border-primary/50 disabled:opacity-50"><x-lucide-refresh-cw class="size-4" /> {{ __('Request a refill') }}</button>
                @endif

                @unless ($cancelOpen || $refillOpen || ($cancelRequested && $live))
                    <p class="text-sm text-muted">{{ __('No actions are available for this order right now.') }}</p>
                @endunless
            </div>
            @if ($refills)
                <ul class="mt-4 space-y-1.5 border-t border-line pt-3 text-xs text-muted">
                    @foreach ($refills as $r)
                        <li class="flex justify-between"><span>{{ __('Refill') }} · {{ \Illuminate\Support\Carbon::parse($r['requested_at'])->format('M j') }}</span><span class="font-semibold text-txt">{{ ucfirst((string) ($r['status'] ?? 'pending')) }}</span></li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    @if ($activity->isNotEmpty())
        <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft">
            <h2 class="mb-3 text-sm font-extrabold text-txt">{{ __('Activity') }}</h2>
            <ol class="space-y-2.5">
                @foreach ($activity as $a)
                    <li class="flex items-start gap-3 text-sm">
                        <span class="mt-1.5 size-2 shrink-0 rounded-full bg-primary" aria-hidden="true"></span>
                        <span class="flex-1 text-txt">{{ $a['text'] }}</span>
                        <time class="text-xs text-muted">{{ \Illuminate\Support\Carbon::parse($a['at'])->diffForHumans() }}</time>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif
</div>