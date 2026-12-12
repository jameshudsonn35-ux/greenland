@php
    $snapshot = $project->package_snapshot ?? [];
    $order = $project->orderItem?->order;
    $hold = $order?->hold;
    $statusClass = match ($project->status) {
        \App\Enums\WebsiteProjectStatus::Completed => 'bg-success-soft text-success-ink',
        \App\Enums\WebsiteProjectStatus::Cancelled, \App\Enums\WebsiteProjectStatus::Rejected => 'bg-danger/10 text-danger',
        default => 'bg-primary-soft text-primary-ink',
    };
@endphp

<div class="space-y-5">
    <a href="{{ route('websites.projects') }}" wire:navigate class="inline-flex items-center gap-1.5 text-xs font-bold text-muted hover:text-primary">
        <flux:icon.arrow-left class="size-4" /> {{ __('My website projects') }}
    </a>

    <section class="card p-5 sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <div class="mb-2 flex flex-wrap items-center gap-2">
                    <span class="font-mono text-[11px] text-muted">{{ $project->reference }}</span>
                    <span class="chip {{ $statusClass }}">{{ $project->status->label() }}</span>
                    @if ($hold?->status === \App\Enums\HoldStatus::Held)
                        <span class="chip bg-success-soft text-success-ink"><flux:icon.lock-closed class="size-3" /> {{ __('Payment held safely') }}</span>
                    @endif
                </div>
                <h1 class="text-lg font-extrabold tracking-tight sm:text-xl">{{ $snapshot['name'] ?? $project->name }}</h1>
                <p class="mt-1 text-[11px] text-muted">{{ $project->kind->label() }} · {{ __('Started :date', ['date' => $project->created_at->format('M j, Y')]) }}</p>
            </div>
            @if (isset($snapshot['price_decimal']))
                <div class="text-right">
                    <div class="text-2xl font-extrabold tabular-nums">{{ \App\Support\Marketplace\MoneyFormatter::format($snapshot['price_decimal'], $project->currency_code) }}</div>
                    <div class="text-[11px] text-muted">{{ $hold?->status === \App\Enums\HoldStatus::Held ? __('Held securely for this project') : __('Wallet payment complete') }}</div>
                </div>
            @endif
        </div>

        @if ($project->expected_delivery_at)
            <div class="mt-5 flex flex-wrap items-center gap-2 rounded-xl bg-surface-2 px-3.5 py-3 text-xs">
                <flux:icon.clock class="size-4 text-primary" />
                <span class="font-semibold">{{ __('Estimated delivery') }}</span>
                <span class="text-muted">{{ $project->expected_delivery_at->format('M j, Y') }}</span>
            </div>
        @endif
    </section>

    @if ($project->status === \App\Enums\WebsiteProjectStatus::Paid)
        <section class="rounded-2xl border border-primary/20 bg-primary-soft/50 p-4" role="status">
            <h2 class="flex items-center gap-2 text-sm font-extrabold"><flux:icon.check-circle class="size-5 text-primary" />{{ __('Your purchase is confirmed') }}</h2>
            <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('The package and payment are attached to this project. Our team will update the project here as work progresses.') }}</p>
        </section>
    @endif

    @if ($project->kind === \App\Enums\WebsiteProjectKind::Custom)
        <section class="card space-y-4 p-5 sm:p-6">
            <div>
                <h2 class="text-sm font-extrabold">{{ __('Your website brief') }}</h2>
                <p class="mt-1 text-xs text-muted">{{ __('This private brief is visible only to you and the Greenland team handling your request.') }}</p>
            </div>
            <p class="whitespace-pre-line text-xs leading-relaxed">{{ $project->description }}</p>
            <div class="grid gap-3 text-xs sm:grid-cols-2">
                @if ($project->business_name)
                    <p><span class="font-bold">{{ __('Business') }}:</span> {{ $project->business_name }}</p>
                @endif
                @if ($project->website_type)
                    <p><span class="font-bold">{{ __('Website type') }}:</span> {{ str($project->website_type)->replace('_', ' ')->title() }}</p>
                @endif
                @if ($project->expected_pages)
                    <p><span class="font-bold">{{ __('Expected pages') }}:</span> {{ $project->expected_pages }}</p>
                @endif
                @if ($project->preferred_colors)
                    <p><span class="font-bold">{{ __('Preferred style') }}:</span> {{ $project->preferred_colors }}</p>
                @endif
                @if ($project->preferred_delivery_date)
                    <p><span class="font-bold">{{ __('Preferred delivery') }}:</span> {{ $project->preferred_delivery_date->format('M j, Y') }}</p>
                @endif
            </div>
            @if ($project->reference_urls)
                <div class="space-y-1">
                    <h3 class="text-[10px] font-bold uppercase tracking-wider text-muted">{{ __('Reference websites') }}</h3>
                    @foreach ($project->reference_urls as $url)
                        <a wire:key="project-reference-{{ $loop->index }}" href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="block break-all text-xs font-semibold text-primary hover:underline">{{ $url }}</a>
                    @endforeach
                </div>
            @endif
            @if ($project->customer_notes)
                <p class="rounded-xl bg-surface-2 p-3 text-xs leading-relaxed"><span class="font-bold">{{ __('Additional notes') }}:</span> {{ $project->customer_notes }}</p>
            @endif
        </section>

        @foreach ($project->quotations as $quotation)
            <section wire:key="website-quotation-{{ $quotation->id }}" class="card space-y-4 p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-extrabold">{{ __('Quotation :version', ['version' => $quotation->version]) }}</h2>
                        <p class="mt-1 font-mono text-[11px] text-muted">{{ $quotation->reference }}</p>
                    </div>
                    <span class="chip {{ $quotation->status === \App\Enums\WebsiteQuotationStatus::Accepted ? 'bg-success-soft text-success-ink' : 'bg-primary-soft text-primary-ink' }}">{{ $quotation->status->label() }}</span>
                </div>
                <div class="grid gap-4 sm:grid-cols-[1fr_auto]">
                    <div class="space-y-3">
                        <div>
                            <h3 class="mb-1 text-[10px] font-bold uppercase tracking-wider text-muted">{{ __('Included scope') }}</h3>
                            <p class="whitespace-pre-line text-xs leading-relaxed">{{ $quotation->scope }}</p>
                        </div>
                        @if ($quotation->deliverables)
                            <div>
                                <h3 class="mb-1 text-[10px] font-bold uppercase tracking-wider text-muted">{{ __('Deliverables') }}</h3>
                                <ul class="space-y-1 text-xs">
                                    @foreach ($quotation->deliverables as $deliverable)
                                        <li wire:key="quotation-{{ $quotation->id }}-deliverable-{{ $loop->index }}" class="flex gap-2"><flux:icon.check class="mt-0.5 size-3.5 shrink-0 text-success" />{{ $deliverable }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        @if ($quotation->customer_note)
                            <p class="text-xs text-muted">{{ $quotation->customer_note }}</p>
                        @endif
                        @if ($quotation->expires_at)
                            <p class="text-[11px] text-muted">{{ __('Valid until :date', ['date' => $quotation->expires_at->format('M j, Y')]) }}</p>
                        @endif
                    </div>
                    <div class="flex flex-col items-start gap-3 sm:items-end">
                        <p class="text-2xl font-extrabold tabular-nums">{{ $quotation->formattedTotal() }}</p>
                        @if ($quotation->status->isOpen() && $project->status === \App\Enums\WebsiteProjectStatus::QuoteSent && (! $quotation->expires_at || $quotation->expires_at->isFuture()))
                            <button wire:click="payForQuotation" wire:loading.attr="disabled" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-primary px-4 text-xs font-extrabold text-primary-foreground transition hover:bg-primary-hover disabled:opacity-60">
                                <flux:icon.lock-closed class="size-4" /> {{ __('Accept and pay') }}
                            </button>
                        @endif
                    </div>
                </div>
            </section>
        @endforeach
        @error('quotation') <p class="rounded-xl bg-danger/10 p-3 text-xs font-semibold text-danger">{{ $message }}</p> @enderror
    @endif

    @if ($deliverables->isNotEmpty())
        <section class="card space-y-3 p-5 sm:p-6">
            <div>
                <h2 class="text-sm font-extrabold">{{ __('Website delivery') }}</h2>
                <p class="mt-1 text-xs text-muted">{{ __('Files shared privately by your Greenland project team.') }}</p>
            </div>
            @foreach ($deliverables as $file)
                <div wire:key="website-deliverable-{{ $file->id }}" class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-surface-2 p-3">
                    <div>
                        <p class="text-xs font-bold">{{ $file->title }}</p>
                        <p class="mt-0.5 text-[11px] text-muted">{{ __('Version :version', ['version' => $file->deliverable?->version ?? 1]) }} · {{ number_format($file->size_bytes / 1024, 0) }} KB</p>
                    </div>
                    <a href="{{ route('websites.project.deliverable', ['reference' => $project->reference, 'file' => $file->id]) }}" class="inline-flex min-h-9 items-center gap-2 rounded-lg bg-primary px-3 text-xs font-bold text-primary-foreground hover:bg-primary-hover">
                        <flux:icon.arrow-down-tray class="size-4" /> {{ __('Download') }}
                    </a>
                </div>
            @endforeach
        </section>
    @endif

    <div class="grid gap-5 lg:grid-cols-3">
        @if ($snapshot !== [])
            <section class="card space-y-4 p-5 sm:p-6 lg:col-span-2">
            <div>
                <h2 class="text-sm font-extrabold">{{ __('Package snapshot') }}</h2>
                <p class="mt-1 text-xs text-muted">{{ __('These are the package details saved when you purchased it.') }}</p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ([
                    'technology_stack' => __('Technology'),
                    'pages' => __('Included pages'),
                    'features' => __('Features'),
                    'deliverables' => __('Deliverables'),
                    'requirements' => __('Requirements'),
                ] as $field => $label)
                    @if (! empty($snapshot[$field]))
                        <div>
                            <h3 class="mb-2 text-[10px] font-bold uppercase tracking-wider text-muted">{{ $label }}</h3>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($snapshot[$field] as $item)
                                    <span wire:key="project-{{ $field }}-{{ $loop->index }}" class="rounded-lg bg-surface-2 px-2.5 py-1.5 text-[11px] font-semibold">{{ $item }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
            @if (! empty($snapshot['license_notes']))
                <div class="border-t border-line pt-4">
                    <h3 class="mb-1.5 text-xs font-bold">{{ __('License notes') }}</h3>
                    <p class="whitespace-pre-line text-xs leading-relaxed text-muted">{{ $snapshot['license_notes'] }}</p>
                </div>
            @endif
            </section>
        @endif

        <aside @class(['space-y-4', 'lg:col-span-3' => $snapshot === []])>
            <section class="card p-5">
                <h2 class="mb-3 text-sm font-extrabold">{{ __('Project details') }}</h2>
                <dl class="space-y-2.5 text-xs">
                    <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Project reference') }}</dt><dd class="font-mono font-semibold">{{ $project->reference }}</dd></div>
                    @if ($order)
                        <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Order number') }}</dt><dd class="font-mono font-semibold">{{ $order->order_number }}</dd></div>
                    @endif
                    @if (isset($snapshot['license_type']))
                        <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('License') }}</dt><dd class="font-semibold">{{ str($snapshot['license_type'])->replace('_', ' ')->title() }}</dd></div>
                    @endif
                    <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Revisions') }}</dt><dd class="font-semibold">{{ $project->revision_limit }}</dd></div>
                </dl>
                @if ($order)
                    <a href="{{ route('marketplace.order.show', ['uuid' => $order->uuid]) }}" wire:navigate class="mt-4 inline-flex min-h-10 items-center gap-2 rounded-xl border border-line px-3 text-xs font-bold transition hover:border-primary hover:text-primary">
                        {{ __('View order and delivery status') }} <flux:icon.arrow-up-right class="size-4" />
                    </a>
                @endif
            </section>
            @if ($order)
                <section class="rounded-2xl border border-success/30 bg-success-soft/60 p-4">
                    <h2 class="flex items-center gap-2 text-xs font-extrabold text-success-ink"><flux:icon.shield-check class="size-4" />{{ __('Protected wallet payment') }}</h2>
                    <p class="mt-1.5 text-[11px] leading-relaxed text-success-ink/80">{{ __('Your wallet payment is held against this website project while it is being fulfilled.') }}</p>
                </section>
            @endif
        </aside>
    </div>
</div>
