@php
    use App\Enums\P2pOrderStatus;
    use App\Support\P2p\P2pAmount;
@endphp

<section class="mx-auto max-w-4xl space-y-5">
    <header class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <a href="{{ route($ordersRoute, $ordersRouteParams) }}" wire:navigate class="text-xs font-bold text-primary hover:underline">{{ __('Back to orders') }}</a>
            <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-txt">{{ __('P2P order') }} · {{ $order->reference }}</h1>
            <p class="mt-1 text-sm text-muted">{{ __('Created :date', ['date' => $order->created_at->format('M j, Y H:i')]) }}</p>
        </div>
        <span class="rounded-full bg-surface-2 px-3 py-1.5 text-xs font-bold text-txt">{{ $order->status->label() }}</span>
    </header>

    @if ($notice !== '')
        <x-ui.alert variant="success">{{ $notice }}</x-ui.alert>
    @endif
    @error('action')
        <x-ui.alert variant="danger" :title="__('The order action could not be completed')">{{ $message }}</x-ui.alert>
    @enderror

    <div class="grid gap-4 md:grid-cols-2">
        <article class="rounded-2xl border border-line bg-surface p-5">
            <h2 class="text-sm font-extrabold text-txt">{{ __('Trade details') }}</h2>
            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('Crypto amount') }}</dt><dd class="text-right font-bold tabular-nums text-txt">{{ P2pAmount::crypto($order->quantity, (int) ($order->asset?->decimals ?? 6)) }} {{ $order->asset_symbol }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('Price') }}</dt><dd class="text-right font-bold tabular-nums text-txt">{{ $order->fiat_currency }} {{ P2pAmount::fiat($order->price, $fiatDecimals) }} / {{ $order->asset_symbol }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('Fiat total') }}</dt><dd class="text-right font-extrabold tabular-nums text-txt">{{ $order->fiat_currency }} {{ P2pAmount::fiat($order->fiat_amount, $fiatDecimals) }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('Network') }}</dt><dd class="text-right font-bold text-txt">{{ $order->network?->name ?? $order->network_code }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted">{{ $isBuyer ? __('Merchant') : __('Buyer') }}</dt><dd class="text-right font-bold text-txt">{{ $isBuyer ? ($order->merchant?->display_name ?? __('Merchant')) : ($order->buyer?->name ?? __('Buyer')) }}</dd></div>
            </dl>
        </article>

        <article class="rounded-2xl border border-line bg-surface p-5">
            <h2 class="text-sm font-extrabold text-txt">{{ __('Receiving address') }}</h2>
            <p class="mt-3 break-all rounded-xl bg-surface-2 p-3 font-mono text-xs leading-relaxed text-txt">{{ $order->receive_address }}</p>
            @if ($order->tx_hash !== null)
                <h3 class="mt-4 text-xs font-bold text-muted">{{ __('Seller transaction reference') }}</h3>
                @if ($explorerUrl)
                    <a href="{{ $explorerUrl }}" target="_blank" rel="noopener noreferrer" class="mt-1 block break-all font-mono text-xs text-primary underline">{{ $order->tx_hash }}</a>
                @else
                    <p class="mt-1 break-all font-mono text-xs text-txt">{{ $order->tx_hash }}</p>
                @endif
                <p class="mt-3 rounded-xl border border-amber-500/30 bg-amber-500/10 p-3 text-xs leading-relaxed text-muted">{{ __('Greenland has not independently verified this transaction. Check your wallet on the correct network before confirming receipt.') }}</p>
            @else
                <p class="mt-3 text-xs leading-relaxed text-muted">{{ __('The seller transfers crypto directly to this address. Confirm that it is correct and supports the selected network.') }}</p>
            @endif
        </article>
    </div>

    <section class="overflow-hidden rounded-2xl border border-line bg-surface" aria-labelledby="p2p-chat-title" @if ($canSendMessages) wire:poll.15s="refreshChat" @endif>
        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4">
            <div>
                <h2 id="p2p-chat-title" class="text-base font-extrabold text-txt">{{ __('Order chat') }}</h2>
                <p class="mt-0.5 text-xs text-muted">{{ __('Keep all order communication here. Never share passwords or wallet recovery phrases.') }}</p>
            </div>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-primary-soft px-2.5 py-1 text-[10px] font-bold text-primary">
                <x-lucide-lock-keyhole class="size-3" aria-hidden="true" />
                {{ __('Private to both traders') }}
            </span>
        </header>
        <div class="max-h-[28rem] min-h-32 space-y-3 overflow-y-auto p-4 sm:p-5" aria-live="polite">
            @forelse ($chatMessages as $chatMessage)
                @php($mine = (int) $chatMessage->sender_id === (int) auth()->id())
                <div wire:key="p2p-message-{{ $chatMessage->id }}" class="flex {{ $mine ? 'justify-end' : 'justify-start' }}">
                    <article class="max-w-[88%] rounded-2xl px-4 py-3 {{ $mine ? 'rounded-br-md bg-primary text-primary-foreground' : 'rounded-bl-md bg-surface-2 text-txt' }}">
                        <div class="mb-1 flex items-center gap-2 text-[10px] {{ $mine ? 'text-primary-foreground/75' : 'text-muted' }}">
                            <span class="font-bold">{{ $mine ? __('You') : ($chatMessage->sender?->name ?? __('Trader')) }}</span>
                            <time datetime="{{ $chatMessage->created_at->toIso8601String() }}">{{ $chatMessage->created_at->format('M j, H:i') }}</time>
                        </div>
                        <p class="whitespace-pre-line break-words text-sm leading-relaxed">{{ $chatMessage->body }}</p>
                    </article>
                </div>
            @empty
                <div class="grid min-h-24 place-items-center text-center">
                    <p class="max-w-sm text-sm text-muted">{{ __('No messages yet. Use this private chat to coordinate details about this order.') }}</p>
                </div>
            @endforelse
        </div>
        @if ($chatNotice !== '')
            <p class="px-5 pb-2 text-xs font-semibold text-primary" role="status">{{ $chatNotice }}</p>
        @endif
        @if ($canSendMessages)
            <form wire:submit="sendMessage" class="border-t border-line p-4 sm:p-5">
                <label for="p2p-message-body" class="sr-only">{{ __('Write a message') }}</label>
                <div class="flex flex-col gap-2 sm:flex-row">
                    <textarea id="p2p-message-body" wire:model="messageBody" rows="2" maxlength="4000" placeholder="{{ __('Write a message about this order...') }}" class="min-h-12 flex-1 resize-y rounded-xl border border-line bg-surface-2 px-3 py-2.5 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20"></textarea>
                    <button type="submit" wire:loading.attr="disabled" wire:target="sendMessage" class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-primary px-5 text-sm font-bold text-primary-foreground hover:bg-primary-hover disabled:opacity-50">
                        <x-lucide-send class="size-4" aria-hidden="true" />
                        <span wire:loading.remove wire:target="sendMessage">{{ __('Send message') }}</span>
                        <span wire:loading wire:target="sendMessage">{{ __('Sending...') }}</span>
                    </button>
                </div>
                @error('messageBody')<p class="mt-2 rounded-lg border border-danger/15 bg-danger/10 px-3 py-2 text-xs font-semibold text-danger" role="alert">{{ $message }}</p>@enderror
            </form>
        @else
            <p class="border-t border-line px-5 py-4 text-xs text-muted">{{ __('This order is closed. Chat history remains available for reference.') }}</p>
        @endif
    </section>

    @if ($order->status === P2pOrderStatus::AwaitingCrypto)
        <div class="rounded-2xl border border-amber-500/30 bg-amber-500/10 p-4 text-sm leading-relaxed text-muted">
            @if ($order->expires_at)
                {{ __('The seller must mark the transfer as sent before :deadline. If the deadline expires without a transfer, the order is refunded automatically.', ['deadline' => $order->expires_at->format('M j, Y H:i')]) }}
            @endif
        </div>
    @elseif ($order->status === P2pOrderStatus::CryptoSent && $order->confirm_by)
        <div class="rounded-2xl border border-line bg-surface p-4 text-sm leading-relaxed text-muted">{{ __('Please check your wallet on :network. The order hold is released to the seller only after you confirm receipt. Confirmation deadline: :deadline.', ['network' => $order->network?->name ?? $order->network_code, 'deadline' => $order->confirm_by->format('M j, Y H:i')]) }}</div>
    @elseif ($order->status === P2pOrderStatus::Disputed)
        <div class="rounded-2xl border border-amber-500/30 bg-amber-500/10 p-4 text-sm leading-relaxed text-muted">
            <p class="font-bold text-txt">{{ __('This order is under staff review. The held wallet funds remain restricted.') }}</p>
            @if ($order->dispute)
                <p class="mt-2">{{ __('Reason') }}: {{ str($order->dispute->category)->after('p2p_')->replace('_', ' ')->title() }}</p>
                <p class="mt-1 whitespace-pre-line">{{ $order->dispute->description }}</p>
            @endif
        </div>
    @elseif ($order->status === P2pOrderStatus::PartiallySettled && $resolution)
        <div class="rounded-2xl border border-amber-500/30 bg-amber-500/10 p-4 text-sm leading-relaxed text-muted">
            <p class="font-bold text-txt">{{ __('Staff partially settled this dispute.') }}</p>
            <p class="mt-2">{{ __('Buyer refund') }}: {{ $order->fiat_currency }} {{ P2pAmount::fiat($resolution->refund_amount, $fiatDecimals) }}</p>
            <p>{{ __('Seller wallet release') }}: {{ $order->fiat_currency }} {{ P2pAmount::fiat($resolution->release_amount, $fiatDecimals) }}</p>
            <p>{{ __('Crypto amount assigned to the seller release') }}: {{ P2pAmount::crypto($resolution->released_asset_amount, (int) ($order->asset?->decimals ?? 6)) }} {{ $resolution->released_asset_symbol }}</p>
            <p class="mt-2">{{ __('The platform does not independently verify blockchain transfers. Check your wallet on the correct network.') }}</p>
        </div>
    @elseif ($order->status === P2pOrderStatus::Refunded && $resolution)
        <div class="rounded-2xl border border-line bg-surface p-4 text-sm leading-relaxed text-muted">
            <p class="font-bold text-txt">{{ __('Staff resolved this dispute with a full buyer refund.') }}</p>
            <p class="mt-2">{{ __('Refunded') }}: {{ $order->fiat_currency }} {{ P2pAmount::fiat($resolution->refund_amount, $fiatDecimals) }}</p>
        </div>
    @endif

    <div class="flex flex-wrap gap-2">
        @if ($isSeller && $order->status === P2pOrderStatus::AwaitingCrypto && $order->expires_at?->isFuture())
            <button type="button" wire:click="openPanel('sent')" class="inline-flex min-h-11 items-center rounded-xl bg-primary px-5 text-sm font-bold text-primary-foreground hover:bg-primary-hover">{{ __('Mark crypto as sent') }}</button>
        @endif
        @if ($isBuyer && $order->status === P2pOrderStatus::AwaitingCrypto && $order->expires_at?->isFuture())
            <button type="button" wire:click="openPanel('cancel')" class="inline-flex min-h-11 items-center rounded-xl border border-line bg-surface px-5 text-sm font-bold text-txt hover:border-red-500">{{ __('Cancel order') }}</button>
        @endif
        @if ($isBuyer && $order->status === P2pOrderStatus::CryptoSent)
            <button type="button" wire:click="openPanel('confirm')" class="inline-flex min-h-11 items-center rounded-xl bg-primary px-5 text-sm font-bold text-primary-foreground hover:bg-primary-hover">{{ __('Confirm crypto received') }}</button>
        @endif
        @if ($canDispute)
            <button type="button" wire:click="openPanel('dispute')" class="inline-flex min-h-11 items-center rounded-xl border border-amber-500/40 bg-amber-500/10 px-5 text-sm font-bold text-txt hover:border-amber-500">{{ __('Open a dispute') }}</button>
        @endif
    </div>

    @if ($panel === 'sent')
        <form wire:submit="markCryptoSent" class="space-y-4 rounded-2xl border border-line bg-surface p-5">
            <h2 class="text-base font-extrabold text-txt">{{ __('Submit transfer reference') }}</h2>
            <p class="text-sm leading-relaxed text-muted">{{ __('Only mark this as sent after transferring the exact crypto amount to the buyer address on the displayed network. The reference is not independently verified by Greenland.') }}</p>
            <label class="block">
                <span class="text-xs font-bold text-txt">{{ __('Transaction hash or reference') }}</span>
                <input type="text" wire:model="transactionHash" maxlength="128" autocomplete="off" class="mt-1 min-h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                @error('transactionHash')<span class="mt-1 block text-xs font-semibold text-danger">{{ $message }}</span>@enderror
            </label>
            <div class="flex gap-2">
                <button type="submit" wire:loading.attr="disabled" class="inline-flex min-h-11 items-center rounded-xl bg-primary px-5 text-sm font-bold text-primary-foreground disabled:opacity-50">{{ __('Submit transfer') }}</button>
                <button type="button" wire:click="openPanel('')" class="inline-flex min-h-11 items-center rounded-xl border border-line px-5 text-sm font-bold text-muted">{{ __('Close') }}</button>
            </div>
        </form>
    @elseif ($panel === 'confirm')
        <div class="space-y-4 rounded-2xl border border-amber-500/30 bg-amber-500/10 p-5">
            <h2 class="text-base font-extrabold text-txt">{{ __('Confirm crypto receipt') }}</h2>
            <p class="text-sm leading-relaxed text-muted">{{ __('This releases the restricted :currency amount to the seller wallet. Confirm only after the full crypto amount has arrived at your address on :network.', ['currency' => $order->fiat_currency, 'network' => $order->network?->name ?? $order->network_code]) }}</p>
            <div class="flex gap-2">
                <button type="button" wire:click="confirmReceived" wire:loading.attr="disabled" class="inline-flex min-h-11 items-center rounded-xl bg-primary px-5 text-sm font-bold text-primary-foreground disabled:opacity-50">{{ __('I received the crypto') }}</button>
                <button type="button" wire:click="openPanel('')" class="inline-flex min-h-11 items-center rounded-xl border border-line px-5 text-sm font-bold text-muted">{{ __('Go back') }}</button>
            </div>
        </div>
    @elseif ($panel === 'cancel')
        <div class="space-y-4 rounded-2xl border border-line bg-surface p-5">
            <h2 class="text-base font-extrabold text-txt">{{ __('Cancel this order?') }}</h2>
            <p class="text-sm leading-relaxed text-muted">{{ __('Cancellation is available only before the seller marks crypto as sent. The wallet hold will be refunded to your wallet.') }}</p>
            <div class="flex gap-2">
                <button type="button" wire:click="cancel" wire:loading.attr="disabled" class="inline-flex min-h-11 items-center rounded-xl border border-red-500/40 bg-red-500/10 px-5 text-sm font-bold text-txt disabled:opacity-50">{{ __('Cancel order and refund') }}</button>
                <button type="button" wire:click="openPanel('')" class="inline-flex min-h-11 items-center rounded-xl border border-line px-5 text-sm font-bold text-muted">{{ __('Keep order') }}</button>
            </div>
        </div>
    @elseif ($panel === 'dispute')
        <form wire:submit="openDispute" class="space-y-4 rounded-2xl border border-line bg-surface p-5">
            <h2 class="text-base font-extrabold text-txt">{{ __('Open a dispute') }}</h2>
            <p class="text-sm leading-relaxed text-muted">{{ __('The order funds remain restricted while staff review. Include relevant details; do not share passwords or private keys.') }}</p>
            <label class="block">
                <span class="text-xs font-bold text-txt">{{ __('Issue') }}</span>
                <select wire:model="disputeCategory" class="mt-1 min-h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm text-txt">
                    <option value="not_received">{{ __('Crypto not received') }}</option>
                    <option value="wrong_amount">{{ __('Wrong amount received') }}</option>
                    <option value="wrong_network">{{ __('Wrong network used') }}</option>
                    <option value="other">{{ __('Other') }}</option>
                </select>
            </label>
            <label class="block">
                <span class="text-xs font-bold text-txt">{{ __('Details') }}</span>
                <textarea wire:model="disputeDescription" rows="4" maxlength="4000" class="mt-1 w-full rounded-xl border border-line bg-surface px-3 py-2 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20"></textarea>
                @error('disputeDescription')<span class="mt-1 block text-xs font-semibold text-danger">{{ $message }}</span>@enderror
            </label>
            <div class="flex gap-2">
                <button type="submit" wire:loading.attr="disabled" class="inline-flex min-h-11 items-center rounded-xl bg-primary px-5 text-sm font-bold text-primary-foreground disabled:opacity-50">{{ __('Submit dispute') }}</button>
                <button type="button" wire:click="openPanel('')" class="inline-flex min-h-11 items-center rounded-xl border border-line px-5 text-sm font-bold text-muted">{{ __('Close') }}</button>
            </div>
        </form>
    @endif
</section>
