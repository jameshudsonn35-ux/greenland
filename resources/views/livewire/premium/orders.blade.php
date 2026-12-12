<div class="space-y-4">
    @error('order')
        <x-ui.alert variant="danger">{{ $message }}</x-ui.alert>
    @enderror

    <div class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" role="group" aria-label="{{ __('Filter premium orders') }}">
        @foreach (['all' => __('All'), 'active' => __('In progress'), 'completed' => __('Completed'), 'closed' => __('Canceled / failed')] as $value => $label)
            <button type="button" wire:click="setFilter('{{ $value }}')" aria-pressed="{{ $filter === $value ? 'true' : 'false' }}"
                @class([
                    'shrink-0 rounded-full border px-3.5 py-2 text-xs font-bold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40',
                    'border-primary bg-primary text-primary-foreground' => $filter === $value,
                    'border-line bg-surface text-txt hover:border-primary/40' => $filter !== $value,
                ])>{{ $label }}</button>
        @endforeach
    </div>

    <div wire:loading.class="opacity-60" wire:target="setFilter,gotoPage,nextPage,previousPage" class="space-y-3">
        @forelse ($orders as $order)
            @php
                $expanded = $selected?->id === $order->id;
                $orderRecord = $order->orderItem?->order;
                $serviceName = $order->plan?->service?->name ?? $order->orderItem?->title_snapshot ?? __('Premium subscription');
                $display = $order->orderItem?->displayMedia() ?? ['type' => 'none', 'url' => null, 'icon' => null, 'glyph' => null];
                $tone = match ($order->status->tone()) {
                    'success' => 'bg-success/10 text-success',
                    'warning' => 'bg-warning/10 text-warning',
                    'danger' => 'bg-danger/10 text-danger',
                    'info' => 'bg-info/10 text-info',
                    default => 'bg-primary/10 text-primary',
                };
            @endphp

            <article wire:key="premium-order-{{ $order->id }}" class="overflow-hidden rounded-2xl border border-line bg-surface">
                <button type="button" wire:click="show({{ $order->id }})" aria-expanded="{{ $expanded ? 'true' : 'false' }}"
                    class="flex w-full items-center gap-3 p-4 text-left hover:bg-surface-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary/40">
                    <span class="grid size-12 shrink-0 place-items-center overflow-hidden rounded-xl bg-primary-soft text-primary">
                        @if ($display['type'] === 'image' && $display['url'])
                            <img src="{{ $display['url'] }}" alt="" loading="lazy" decoding="async" class="size-full object-cover">
                        @elseif ($display['type'] === 'icon' && $display['icon'])
                            <x-dynamic-component :component="'heroicon-o-'.$display['icon']" class="size-6" aria-hidden="true" />
                        @elseif ($display['type'] === 'glyph' && $display['glyph'])
                            <span class="text-2xl" aria-hidden="true">{{ $display['glyph'] }}</span>
                        @else
                            <x-heroicon-o-sparkles class="size-6" aria-hidden="true" />
                        @endif
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
                            <span class="truncate text-sm font-extrabold text-txt">{{ $serviceName }}</span>
                            <span class="text-xs text-muted">{{ $order->plan?->duration_label ?? __('Subscription') }}@if ($order->orderItem?->quantity > 1) × {{ $order->orderItem->quantity }}@endif</span>
                        </span>
                        <span class="mt-0.5 block truncate text-xs text-muted">{{ $copy['account_label'] }}: {{ $order->primary_identifier_masked }}</span>
                        <span class="mt-1 block text-[11px] text-muted">{{ $orderRecord?->order_number }} · {{ $order->created_at?->translatedFormat('j M Y') }}</span>
                    </span>
                    <span class="flex shrink-0 flex-col items-end gap-1.5">
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold {{ $tone }}"><span class="size-1.5 rounded-full bg-current" aria-hidden="true"></span>{{ $order->status->label() }}</span>
                        @if ($orderRecord)
                            <span class="text-sm font-extrabold tabular-nums text-txt">{{ \App\Support\Marketplace\MoneyFormatter::format($orderRecord->total, $orderRecord->currency_code) }}</span>
                        @endif
                    </span>
                </button>

                @if ($expanded && $selected)
                    <div class="space-y-5 border-t border-line bg-surface-2/40 p-4 sm:p-5">
                        @php
                            $statusVariant = match ($selected->status->tone()) {
                                'success' => 'success',
                                'warning' => 'warning',
                                'danger' => 'danger',
                                'info' => 'info',
                                default => 'brand',
                            };
                        @endphp
                        <x-ui.alert :variant="$statusVariant">
                            {{ $selected->status->description() }}
                        </x-ui.alert>

                        @if ($selected->status === \App\Enums\PremiumOrderStatus::AwaitingRecipient && $selected->instructions_snapshot)
                            <div class="rounded-xl border border-warning/40 bg-surface p-3.5 text-xs leading-relaxed">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-warning">{{ __('What to do now') }}</div>
                                <p class="mt-1.5 whitespace-pre-line text-txt">{{ $selected->instructions_snapshot }}</p>
                            </div>
                        @endif

                        <div class="grid gap-5 lg:grid-cols-2">
                            <section>
                                <h3 class="mb-2 text-[10px] font-bold uppercase tracking-wider text-muted">{{ __('Order') }}</h3>
                                <div class="rounded-xl border border-line bg-surface p-3.5 text-xs">
                                    <div class="font-bold text-txt">{{ $selected->plan?->service?->name ?? __('Premium subscription') }} <span class="font-normal text-muted">· {{ $selected->plan?->duration_label }}</span></div>
                                    <dl class="mt-3 space-y-1.5 border-t border-line pt-3">
                                        <div class="flex justify-between"><dt class="text-muted">{{ __('Order number') }}</dt><dd class="font-semibold">{{ $selected->orderItem?->order?->order_number }}</dd></div>
                                        <div class="flex justify-between"><dt class="text-muted">{{ __('Payment') }}</dt><dd class="font-semibold">{{ __('Paid from wallet') }}</dd></div>
                                        <div class="flex justify-between border-t border-line pt-2 text-sm font-extrabold">
                                            <dt>{{ __('Total') }}</dt>
                                            <dd class="tabular-nums">{{ \App\Support\Marketplace\MoneyFormatter::format($selected->orderItem->order->total, $selected->orderItem->order->currency_code) }}</dd>
                                        </div>
                                    </dl>
                                </div>
                            </section>

                            <section>
                                <h3 class="mb-2 text-[10px] font-bold uppercase tracking-wider text-muted">{{ $copy['account_heading'] }}</h3>
                                <div class="rounded-xl border border-line bg-surface p-3.5 text-xs leading-relaxed">
                                    <div class="font-bold text-txt">{{ $selected->primary_identifier_masked }}</div>
                                    @if ($regionName || $selected->region_code)
                                        <div class="text-muted">{{ __($copy['region_label'], ['region' => $regionName ?? $selected->region_code]) }}</div>
                                    @endif
                                    <p class="mt-2 text-[11px] text-muted">{{ $copy['account_masked_notice'] }}</p>
                                    @if ($selected->estimated_fulfillment_minutes && ! $selected->status->isFinal())
                                        <div class="mt-2 text-muted">{{ __('Estimated fulfillment:') }} <span class="font-semibold text-txt">{{ trans_choice(':count minute|:count minutes', $selected->estimated_fulfillment_minutes, ['count' => $selected->estimated_fulfillment_minutes]) }}</span></div>
                                    @endif
                                </div>
                            </section>
                        </div>

                        @if ($selected->activation_guide_snapshot['after_order'] ?? [])
                            <section class="rounded-xl border border-line bg-surface p-3.5">
                                <h3 class="flex items-center gap-2 text-xs font-bold text-txt"><x-heroicon-o-clock class="size-4 text-primary" aria-hidden="true" /> {{ __('What happens next') }}</h3>
                                <ol class="mt-2.5 space-y-2">
                                    @foreach ($selected->activation_guide_snapshot['after_order'] as $line)
                                        <li wire:key="premium-order-next-{{ $loop->index }}" class="flex gap-2.5 text-xs leading-relaxed text-muted"><span class="grid size-4 shrink-0 place-items-center rounded-full bg-primary/10 text-[10px] font-bold text-primary">{{ $loop->iteration }}</span><span>{{ $line }}</span></li>
                                    @endforeach
                                </ol>
                            </section>
                        @endif

                        <section>
                            <h3 class="mb-2 text-[10px] font-bold uppercase tracking-wider text-muted">{{ __('Progress') }}</h3>
                            <ol class="space-y-3 border-l border-line pl-4">
                                @forelse ($selected->events as $event)
                                    <li wire:key="premium-event-{{ $event->id }}" class="relative text-xs">
                                        <span class="absolute -left-[1.4rem] top-1 size-2.5 rounded-full border-2 border-surface bg-primary"></span>
                                        <div class="font-bold text-txt">{{ $event->new_status?->label() ?? __('Update') }}</div>
                                        <div class="text-[11px] text-muted">{{ $event->created_at?->translatedFormat('j M Y, H:i') }}@if ($event->message) · {{ $event->message }}@endif</div>
                                    </li>
                                @empty
                                    <li class="text-xs text-muted">{{ __('No progress updates yet.') }}</li>
                                @endforelse
                            </ol>
                        </section>

                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <button type="button" wire:click="closeDetails" class="text-xs font-bold text-muted hover:text-txt">{{ __('Close details') }}</button>
                            @if ($selected->status->customerCanCancel())
                                <flux:button type="button" wire:click="cancel({{ $selected->id }})" wire:confirm="{{ __('Cancel this order? The full amount will be refunded to your wallet.') }}" wire:loading.attr="disabled" wire:target="cancel" variant="danger" size="sm" icon="x-mark">
                                    {{ __('Cancel order') }}
                                </flux:button>
                            @endif
                        </div>
                    </div>
                @endif
            </article>
        @empty
            <div class="rounded-2xl border border-dashed border-line bg-surface px-6 py-14 text-center">
                <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-primary-soft text-primary"><x-heroicon-o-clipboard-document-list class="size-6" aria-hidden="true" /></span>
                <h3 class="mt-4 text-sm font-extrabold text-txt">{{ $copy['empty_title'] }}</h3>
                <p class="mx-auto mt-1 max-w-xs text-xs text-muted">{{ $copy['empty_description'] }}</p>
                <button type="button" wire:click="$parent.setTab('services')" class="mt-4 text-xs font-bold text-primary hover:underline">{{ __('Browse subscriptions') }}</button>
            </div>
        @endforelse
    </div>

    @if ($orders->hasPages())
        <div>{{ $orders->links() }}</div>
    @endif
</div>
