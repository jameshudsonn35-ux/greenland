<div class="space-y-6">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">{{ __('My website projects') }}</h1>
            <p class="mt-1 text-sm text-muted">{{ __('Track ready-made purchases and custom website requests in one place.') }}</p>
        </div>
    </div>

    @forelse ($projects as $project)
        @php
            $hold = $project->orderItem?->order?->hold;
            $statusClass = match ($project->status) {
                \App\Enums\WebsiteProjectStatus::Completed => 'bg-success-soft text-success-ink',
                \App\Enums\WebsiteProjectStatus::Cancelled, \App\Enums\WebsiteProjectStatus::Rejected => 'bg-danger/10 text-danger',
                default => 'bg-primary-soft text-primary-ink',
            };
            $snapshot = $project->package_snapshot ?? [];
        @endphp
        <a wire:key="website-project-{{ $project->id }}" href="{{ route('websites.project', ['reference' => $project->reference]) }}" wire:navigate
            class="card flex flex-col gap-3 p-4 transition hover:-translate-y-0.5 hover:border-primary sm:flex-row sm:items-center">
            <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-primary-soft text-primary"><flux:icon.globe-alt class="size-6" /></span>
            <div class="min-w-0 flex-1">
                <div class="mb-1.5 flex flex-wrap items-center gap-2">
                    <span class="font-mono text-[11px] text-muted">{{ $project->reference }}</span>
                    <span class="chip {{ $statusClass }}">{{ $project->status->label() }}</span>
                    @if ($hold?->status === \App\Enums\HoldStatus::Held)
                        <span class="chip bg-success-soft text-success-ink">{{ __('Payment held') }}</span>
                    @endif
                </div>
                <h2 class="truncate text-sm font-bold">{{ $snapshot['name'] ?? $project->name }}</h2>
                <p class="mt-0.5 text-[11px] text-muted">
                    {{ $project->kind->label() }} · {{ __('Updated :time', ['time' => $project->last_activity_at?->diffForHumans() ?? $project->updated_at->diffForHumans()]) }}
                    @if ($project->expected_delivery_at && ! $project->status->isTerminal())
                        · {{ __('Expected :date', ['date' => $project->expected_delivery_at->format('M j')]) }}
                    @endif
                </p>
            </div>
            @if (isset($snapshot['price_decimal']))
                <div class="shrink-0 text-right">
                    <div class="text-sm font-extrabold tabular-nums">{{ \App\Support\Marketplace\MoneyFormatter::format($snapshot['price_decimal'], $project->currency_code) }}</div>
                    <div class="text-[10px] text-muted">{{ $hold?->status === \App\Enums\HoldStatus::Held ? __('Held safely') : __('Paid') }}</div>
                </div>
            @elseif ($project->acceptedQuotation)
                <div class="shrink-0 text-right">
                    <div class="text-sm font-extrabold tabular-nums">{{ $project->acceptedQuotation->formattedTotal() }}</div>
                    <div class="text-[10px] text-muted">{{ $hold?->status === \App\Enums\HoldStatus::Held ? __('Held safely') : __('Paid') }}</div>
                </div>
            @elseif ($project->status === \App\Enums\WebsiteProjectStatus::QuoteSent)
                <div class="shrink-0 text-right text-xs font-bold text-primary">{{ __('Quotation ready') }}</div>
            @endif
        </a>
    @empty
        <x-ui.empty-state
            icon="globe"
            :title="__('No website projects yet')"
            :text="__('Your website purchases and custom requests will appear here.')"
        >
            <x-slot:action>
                <div class="flex flex-wrap justify-center gap-2">
                    <a href="{{ route('websites.index') }}" wire:navigate class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-primary px-5 text-sm font-extrabold text-primary-foreground transition hover:bg-primary-hover">
                        <flux:icon.squares-2x2 class="size-4" /> {{ __('Explore websites') }}
                    </a>
                    <a href="{{ route('websites.request') }}" wire:navigate class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-line bg-surface px-5 text-sm font-bold transition hover:border-primary">
                        <flux:icon.chat-bubble-left-right class="size-4" /> {{ __('Request a custom website') }}
                    </a>
                </div>
            </x-slot:action>
        </x-ui.empty-state>
    @endforelse

    <div class="vellora-pagination">{{ $projects->links() }}</div>
</div>
