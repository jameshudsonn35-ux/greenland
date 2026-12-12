<div class="mx-auto w-full max-w-4xl space-y-6">
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-txt">{{ __('Boosting orders') }}</h1>
            <p class="mt-1 text-sm text-muted">{{ __('Track delivery, cancel or request a refill.') }}</p>
        </div>
        <a href="{{ route('boost.new') }}" wire:navigate class="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2 text-sm font-bold text-white hover:opacity-90">
            <x-lucide-rocket class="size-4" /> {{ __('New order') }}
        </a>
    </header>

    <div class="flex flex-wrap gap-2" role="tablist">
        @foreach (['all' => __('All'), 'active' => __('Active'), 'completed' => __('Completed'), 'refunded' => __('Refunded')] as $value => $label)
            <button type="button" role="tab" wire:click="setFilter('{{ $value }}')" aria-selected="{{ $filter === $value ? 'true' : 'false' }}"
                @class(['rounded-full border px-4 py-1.5 text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-primary', 'border-primary bg-primary-soft text-primary' => $filter === $value, 'border-line text-muted hover:text-txt' => $filter !== $value])>{{ $label }}</button>
        @endforeach
    </div>

    @forelse ($orders as $o)
        @php($st = \App\Support\Boost\OrderPresenter::status($o->status, $o->attempt_state))
        @php($done = $o->status === 'completed' ? (int) $o->quantity : (int) $o->quantity_delivered)
        <a href="{{ route('boost.orders.show', ['number' => $o->order_number]) }}" wire:navigate wire:key="o-{{ $o->order_number }}"
            class="block rounded-3xl border border-line bg-surface p-5 shadow-soft transition hover:border-primary/50 focus-visible:outline-2 focus-visible:outline-primary">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="font-mono text-[11px] text-muted">#{{ $o->order_number }} · {{ \Illuminate\Support\Carbon::parse($o->created_at)->format('M j, Y') }}</p>
                    <p class="mt-1 truncate font-bold text-txt">{{ $o->title_snapshot }}</p>
                    <p class="mt-0.5 truncate text-xs text-muted">{{ number_format((int) $o->quantity) }} · {{ \Illuminate\Support\Str::limit($o->target, 56) }}</p>
                </div>
                <div class="text-right">
                    <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold {{ \App\Support\Boost\OrderPresenter::toneClass($st['tone']) }}">{{ $st['label'] }}</span>
                    <p class="mt-1.5 text-sm font-extrabold text-txt">{{ \App\Support\Marketplace\MoneyFormatter::format(\App\Support\Marketplace\MoneyMath::normalize($o->total), $o->currency_code) }}</p>
                </div>
            </div>
            @if (in_array($o->status, ['in_progress', 'completed', 'partially_refunded'], true))
                <div class="mt-4 h-1.5 overflow-hidden rounded-full bg-line/50" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ \App\Support\Boost\OrderPresenter::progress($done, (int) $o->quantity) }}">
                    <div class="h-full rounded-full bg-primary" style="width: {{ \App\Support\Boost\OrderPresenter::progress($done, (int) $o->quantity) }}%"></div>
                </div>
            @endif
        </a>
    @empty
        <x-ui.empty-state icon="rocket" :title="__('No orders here')" :text="__('Orders you place will appear here.')">
            <x-slot:action>
                <a href="{{ route('boost.new') }}" wire:navigate class="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2 text-sm font-bold text-white hover:opacity-90">{{ __('Place an order') }}</a>
            </x-slot:action>
        </x-ui.empty-state>
    @endforelse

    {{ $orders->links() }}
</div>