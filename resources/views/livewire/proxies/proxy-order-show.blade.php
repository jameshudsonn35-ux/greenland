@php
    $detailCopy = $copy['detail'];
    $location = collect([$order->city, $order->region, $order->country?->name])
        ->filter(fn ($part) => filled($part))
        ->implode(', ');
    $quantity = $order->pricing_model === \App\Enums\ProxyPricingModel::PerGb
        ? number_format((float) $order->quantity, 3) . ' GB'
        : number_format((float) ($order->ip_count ?? $order->quantity), 0) . ' IP(s)';
    $protocols = $order->credentials
        ->pluck('protocol')
        ->map(fn ($protocol) => $protocol->label())
        ->unique()
        ->implode(', ');
@endphp

<div class="mx-auto w-full max-w-6xl space-y-5 text-txt" @if (in_array($order->status, [\App\Enums\ProxyOrderStatus::Pending, \App\Enums\ProxyOrderStatus::Provisioning], true)) wire:poll.30s @endif>
    <a href="{{ route('proxies.index', ['tab' => 'orders']) }}" wire:navigate
        class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-line bg-surface px-3.5 text-sm font-bold text-muted transition hover:border-primary hover:text-primary">
        <flux:icon.arrow-left variant="outline" class="size-4" />
        {{ __($detailCopy['back']) }}
    </a>

    <header class="rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <p class="font-mono text-[11px] text-muted">{{ __($detailCopy['reference'], ['reference' => $order->reference]) }} · {{ $order->created_at?->format('M j, Y H:i') }}</p>
                <h1 class="mt-1 text-xl font-extrabold tracking-tight sm:text-2xl">
                    {{ $order->product?->name ?? $order->proxy_type->label() }}
                </h1>
                <p class="mt-1 text-sm text-muted">
                    {{ $order->proxy_type->label() }} · {{ $location ?: __('Worldwide') }} · {{ $quantity }}
                </p>
            </div>
            <span class="inline-flex rounded-full border px-3 py-1 text-xs font-extrabold {{ $status['classes'] }}">
                {{ __($status['label']) }}
            </span>
        </div>

        <div class="mt-5 border-t border-line pt-5">
            <h2 class="text-sm font-extrabold">{{ __($detailCopy['progress_title']) }}</h2>
            <ol class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach ($progress as $step)
                    <li wire:key="proxy-progress-{{ $loop->index }}" class="min-w-0">
                        <div class="mb-2 h-1.5 rounded-full {{ $step['bar'] }}" aria-hidden="true"></div>
                        <p class="text-xs font-bold">{{ $step['label'] }}</p>
                        <p class="mt-0.5 text-[11px] leading-relaxed text-muted">{{ $step['detail'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </header>

    @if ($notice)
        <x-ui.alert variant="warning" role="status">
            {{ $notice }}
        </x-ui.alert>
    @endif

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start">
        <div class="space-y-5">
            <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-6">
                <div>
                    <h2 class="text-base font-extrabold">{{ __($detailCopy['credentials']['title']) }}</h2>
                    <p class="mt-1 text-sm leading-relaxed text-muted">{{ __($detailCopy['credentials']['description']) }}</p>
                </div>

                @if ($order->credentials->isEmpty())
                    <p class="mt-4 rounded-2xl bg-surface-2 px-4 py-3 text-sm text-muted" role="status">
                        @if (in_array($order->status, [\App\Enums\ProxyOrderStatus::Pending, \App\Enums\ProxyOrderStatus::Provisioning], true))
                            {{ __($detailCopy['credentials']['provisioning']) }}
                        @else
                            {{ __($detailCopy['credentials']['unavailable']) }}
                        @endif
                    </p>
                @else
                    <div class="mt-4 flex flex-col gap-3">
                        @foreach ($order->credentials as $credential)
                            @php
                                $isRevealed = (int) ($revealedCredential['credential_id'] ?? 0) === (int) $credential->getKey();
                                $canReveal = in_array($order->status, [\App\Enums\ProxyOrderStatus::Active, \App\Enums\ProxyOrderStatus::QuotaExhausted], true)
                                    && $credential->isUsable();
                            @endphp

                            <article wire:key="proxy-detail-credential-{{ $credential->id }}" class="rounded-2xl border border-line bg-surface-2/50 p-4">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <h3 class="text-sm font-extrabold">{{ $credential->label ?: $credential->protocol->label() }}</h3>
                                        <p class="mt-1 break-all font-mono text-xs font-semibold">{{ $credential->host }}:{{ $credential->port }}</p>
                                        @if ($credential->ip_address_masked)
                                            <p class="mt-1 text-xs text-muted">{{ __($detailCopy['credentials']['ip_address']) }}: {{ $credential->ip_address_masked }}</p>
                                        @endif
                                    </div>

                                    @if ($canReveal)
                                        <button type="button"
                                            @if ($isRevealed) wire:click="hideCredentials" @else wire:click="revealCredential({{ $credential->id }})" @endif
                                            wire:loading.attr="disabled"
                                            class="inline-flex min-h-10 shrink-0 items-center justify-center gap-2 rounded-xl border border-line bg-surface px-3.5 text-xs font-bold transition hover:border-primary hover:text-primary disabled:cursor-wait disabled:opacity-60">
                                            @if ($isRevealed)
                                                <flux:icon.eye-slash variant="outline" class="size-4" />
                                                {{ __($detailCopy['credentials']['hide']) }}
                                            @else
                                                <flux:icon.eye variant="outline" class="size-4" />
                                                {{ __($detailCopy['credentials']['reveal']) }}
                                            @endif
                                        </button>
                                    @endif
                                </div>

                                @if ($isRevealed)
                                    <dl class="mt-4 grid gap-2 border-t border-line pt-4 text-sm sm:grid-cols-2">
                                        @if (isset($revealedCredential['username']))
                                            <div>
                                                <dt class="text-xs text-muted">{{ __($detailCopy['credentials']['username']) }}</dt>
                                                <dd class="mt-1 break-all font-mono font-semibold">{{ $revealedCredential['username'] }}</dd>
                                            </div>
                                        @endif
                                        @if (isset($revealedCredential['password']))
                                            <div>
                                                <dt class="text-xs text-muted">{{ __($detailCopy['credentials']['password']) }}</dt>
                                                <dd class="mt-1 break-all font-mono font-semibold">{{ $revealedCredential['password'] }}</dd>
                                            </div>
                                        @endif
                                        <div>
                                            <dt class="text-xs text-muted">{{ __($detailCopy['credentials']['protocol']) }}</dt>
                                            <dd class="mt-1 font-semibold">{{ $revealedCredential['protocol'] }}</dd>
                                        </div>
                                        @if (is_string($revealedCredential['hints'] ?? null))
                                            <div class="sm:col-span-2">
                                                <dd class="text-xs leading-relaxed text-muted">{{ $revealedCredential['hints'] }}</dd>
                                            </div>
                                        @endif
                                    </dl>
                                @endif

                                <p class="mt-3 border-t border-line pt-3 text-[11px] text-muted">
                                    {{ __($detailCopy['credentials']['revealed_count'], ['count' => $credential->reveal_count]) }}
                                    @if ($credential->last_revealed_at)
                                        · {{ __($detailCopy['credentials']['last_revealed'], ['time' => $credential->last_revealed_at->diffForHumans()]) }}
                                    @else
                                        · {{ __($detailCopy['credentials']['not_revealed']) }}
                                    @endif
                                </p>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

            @if ($order->traffic_quota_bytes !== null)
                <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-6">
                    <h2 class="text-base font-extrabold">{{ __($detailCopy['usage']['title']) }}</h2>
                    <div class="mt-4 flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold text-muted">{{ __($detailCopy['usage']['traffic_used']) }}</p>
                            <p class="mt-1 text-xl font-extrabold tabular-nums">
                                {{ number_format($order->traffic_used_bytes / 1000000000, 3) }}
                                <span class="text-sm font-semibold text-muted">/ {{ number_format($order->traffic_quota_bytes / 1000000000, 3) }} GB</span>
                            </p>
                        </div>
                        <p class="text-sm font-bold text-primary">
                            {{ __($detailCopy['usage']['remaining'], ['amount' => number_format(($order->remainingBytes() ?? 0) / 1000000000, 3)]) }}
                        </p>
                    </div>
                    <div class="mt-4 h-2 overflow-hidden rounded-full bg-surface-2" role="progressbar"
                        aria-label="{{ __($detailCopy['usage']['traffic_used']) }}"
                        aria-valuenow="{{ $order->usagePercent() ?? 0 }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="h-full rounded-full bg-primary transition-all" style="width: {{ $order->usagePercent() ?? 0 }}%"></div>
                    </div>
                </section>
            @elseif ($order->term_days)
                <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-6">
                    <h2 class="text-base font-extrabold">{{ __($detailCopy['usage']['title']) }}</h2>
                    <dl class="mt-4 space-y-3 text-sm">
                        <div class="flex justify-between gap-4">
                            <dt class="text-muted">{{ __($detailCopy['usage']['time_remaining']) }}</dt>
                            <dd class="text-right font-bold">
                                {{ $order->expires_at?->isFuture() ? $order->expires_at->diffForHumans() : __($detailCopy['usage']['ended']) }}
                            </dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-muted">{{ __($detailCopy['summary']['term']) }}</dt>
                            <dd class="font-bold">{{ __($detailCopy['usage']['term'], ['days' => $order->term_days]) }}</dd>
                        </div>
                    </dl>
                </section>
            @endif
        </div>

        <aside class="space-y-5">
            <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft">
                <h2 class="text-base font-extrabold">{{ __($detailCopy['summary']['title']) }}</h2>
                <dl class="mt-3 divide-y divide-line text-sm">
                    <div class="flex justify-between gap-4 py-2.5">
                        <dt class="text-muted">{{ __($detailCopy['summary']['type']) }}</dt>
                        <dd class="text-right font-bold">{{ $order->proxy_type->label() }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-2.5">
                        <dt class="text-muted">{{ __($detailCopy['summary']['location']) }}</dt>
                        <dd class="text-right font-bold">{{ $location ?: __('Worldwide') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-2.5">
                        <dt class="text-muted">{{ __($detailCopy['summary']['protocols']) }}</dt>
                        <dd class="text-right font-bold">{{ $protocols ?: __($detailCopy['summary']['not_available']) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-2.5">
                        <dt class="text-muted">{{ __($detailCopy['summary']['rotation']) }}</dt>
                        <dd class="text-right font-bold">{{ $order->rotation_mode->label() }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-2.5">
                        <dt class="text-muted">{{ __($detailCopy['summary']['quantity']) }}</dt>
                        <dd class="text-right font-bold">{{ $quantity }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-2.5">
                        <dt class="text-muted">{{ __($detailCopy['summary']['term']) }}</dt>
                        <dd class="text-right font-bold">
                            {{ $order->term_days ? __($detailCopy['usage']['term'], ['days' => $order->term_days]) : __($detailCopy['summary']['not_available']) }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4 py-2.5">
                        <dt class="text-muted">{{ __($detailCopy['summary']['paid']) }}</dt>
                        <dd class="text-right font-bold">{{ \App\Support\Marketplace\MoneyFormatter::format($order->quoted_price, $order->quote_currency) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-2.5">
                        <dt class="text-muted">{{ __($detailCopy['summary']['ordered']) }}</dt>
                        <dd class="text-right font-bold">{{ $order->created_at?->format('M j, Y') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-2.5">
                        <dt class="text-muted">{{ __($detailCopy['summary']['expires']) }}</dt>
                        <dd class="text-right font-bold">{{ $order->expires_at?->format('M j, Y') ?? __($detailCopy['summary']['not_available']) }}</dd>
                    </div>
                </dl>
            </section>

            <section class="rounded-3xl border border-primary/20 bg-primary-soft/40 p-5">
                <h2 class="text-sm font-extrabold">{{ __($detailCopy['help']['title']) }}</h2>
                <p class="mt-1.5 text-xs leading-relaxed text-muted">{{ __($detailCopy['help']['description']) }}</p>
                <a href="{{ route('support.index') }}" wire:navigate
                    class="mt-4 inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-xl bg-primary px-4 text-sm font-bold text-primary-foreground transition hover:bg-primary-hover">
                    {{ __($detailCopy['help']['button']) }}
                    <flux:icon.arrow-up-right variant="outline" class="size-4" />
                </a>
            </section>
        </aside>
    </div>
</div>
