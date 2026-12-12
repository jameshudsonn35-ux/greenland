<div class="mx-auto w-full max-w-5xl space-y-5" x-data="{ howOpen: false }" x-on:keydown.escape.window="howOpen = false">
    <header class="relative isolate overflow-hidden rounded-[2rem] bg-gradient-to-br from-primary-deep via-primary to-primary-hover px-5 py-7 text-white shadow-soft sm:px-8 sm:py-9 lg:px-10">
        <div class="pointer-events-none absolute -right-36 top-1/2 size-80 -translate-y-1/2 rounded-full border border-white/10" aria-hidden="true">
            <div class="absolute inset-8 rounded-full border border-white/10"></div>
            <div class="absolute inset-16 rounded-full border border-white/10"></div>
            <div class="absolute inset-24 rounded-full border border-white/10"></div>
        </div>
        <div class="relative flex flex-wrap items-end justify-between gap-5">
            <div class="max-w-2xl">
                <p class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-wide text-white">
                    <x-lucide-rocket class="size-4" aria-hidden="true" />
                    {{ __(config('boost.copy.page.eyebrow')) }}
                </p>
                <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">{{ __(config('boost.copy.page.title')) }}</h1>
                <p class="mt-2 max-w-xl text-sm leading-relaxed text-white/80">{{ __(config('boost.copy.page.description')) }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" x-on:click="howOpen = true" aria-haspopup="dialog" aria-controls="boost-how-it-works" :aria-expanded="howOpen.toString()" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 text-xs font-bold text-white transition hover:bg-white/20 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                    <x-lucide-circle-help class="size-4" aria-hidden="true" />
                    {{ __(config('boost.copy.page.how_it_works_button')) }}
                </button>
                <a href="{{ route('boost.orders') }}" wire:navigate class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-white px-4 text-xs font-extrabold text-primary-deep transition hover:bg-white/90">
                    <x-lucide-clock class="size-4" aria-hidden="true" />
                    {{ __(config('boost.copy.page.my_orders_button')) }}
                </a>
            </div>
        </div>
    </header>

    @php
        $howItWorks = config('boost.copy.how_it_works');
    @endphp
    <div x-cloak x-show="howOpen" x-on:click.self="howOpen = false" class="!m-0 fixed inset-0 z-[110] flex items-end justify-center bg-black/55 backdrop-blur-md sm:items-center sm:p-4" role="presentation">
        <section x-trap.noscroll="howOpen" role="dialog" aria-modal="true" aria-labelledby="boost-how-title" id="boost-how-it-works" class="flex max-h-[100dvh] w-full max-w-xl flex-col overflow-hidden rounded-t-3xl border border-line bg-surface shadow-soft sm:max-h-[calc(100dvh-2rem)] sm:rounded-3xl">
            <div class="flex shrink-0 items-start justify-between gap-4 border-b border-line px-5 py-4 sm:px-7">
                <div>
                    <h2 id="boost-how-title" class="text-xl font-extrabold text-txt">{{ __($howItWorks['title']) }}</h2>
                    <p class="mt-1 text-sm leading-relaxed text-muted">{{ __($howItWorks['intro']) }}</p>
                </div>
                <button type="button" x-on:click="howOpen = false" aria-label="{{ __('Close') }}" class="grid size-9 shrink-0 place-items-center rounded-full bg-surface-2 text-txt transition hover:bg-surface-3 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                    <x-lucide-x class="size-4" aria-hidden="true" />
                </button>
            </div>
            <div class="min-h-0 flex-1 space-y-4 overflow-y-auto px-5 py-4 sm:px-7">
                <ol class="space-y-3">
                    @foreach ($howItWorks['steps'] as $step)
                        <li wire:key="boost-how-step-{{ $loop->index }}" class="flex gap-3 rounded-2xl border border-line bg-surface-2/50 p-3.5">
                            <span class="grid size-8 shrink-0 place-items-center rounded-full bg-primary text-xs font-extrabold text-primary-foreground">{{ $loop->iteration }}</span>
                            <span>
                                <span class="block text-sm font-bold text-txt">{{ __($step['title']) }}</span>
                                <span class="mt-0.5 block text-xs leading-relaxed text-muted">{{ __($step['description']) }}</span>
                            </span>
                        </li>
                    @endforeach
                </ol>
                <x-ui.alert variant="warning" :title="__($howItWorks['safety_title'])">
                    {{ __($howItWorks['safety']) }}
                </x-ui.alert>
            </div>
            <div class="shrink-0 bg-surface px-5 pb-4 pt-2 sm:px-7 sm:pb-5">
                <button type="button" x-on:click="howOpen = false" class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-primary px-4 text-xs font-extrabold text-primary-foreground transition hover:bg-primary-hover sm:w-auto">{{ __($howItWorks['close']) }}</button>
            </div>
        </section>
    </div>

    <x-ui.alert variant="brand" :title="__('A quick reminder')">
        {{ __(config('boost.notice')) }}
    </x-ui.alert>

    @if ($previewMode)
        <section class="space-y-4">
            <x-ui.alert variant="info" :title="__('Local provider catalogue preview')">
                {{ __('These imported listings are for local review only. They are not approved or tested, and orders are disabled.') }}
                <x-slot:actions>
                    <span class="rounded-full bg-info/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-info">{{ __('Read only') }}</span>
                </x-slot:actions>
            </x-ui.alert>

            <div class="space-y-4 rounded-3xl border border-line bg-surface p-4 shadow-soft sm:p-5">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h2 class="text-sm font-extrabold text-txt">{{ __('Imported services') }}</h2>
                        <p class="mt-1 text-xs text-muted">{{ trans_choice(':count service|:count services', $previewMappings->total(), ['count' => number_format($previewMappings->total())]) }}</p>
                    </div>
                    <label class="block w-full sm:max-w-sm">
                        <span class="mb-1.5 block text-xs font-bold text-txt">{{ __('Search services') }}</span>
                        <input type="search" wire:model.live.debounce.300ms="previewSearch" maxlength="100" placeholder="{{ __('Name, platform, type or provider ID') }}" class="w-full rounded-xl border border-line bg-surface px-3.5 py-2.5 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                    </label>
                </div>
                <div wire:loading.class="opacity-60" wire:target="previewSearch,gotoPage,nextPage,previousPage" class="grid gap-3 transition sm:grid-cols-2 xl:grid-cols-3">
                    @forelse ($previewMappings as $service)
                        <article wire:key="preview-service-{{ $service->id }}" class="flex min-w-0 flex-col gap-3 rounded-2xl border border-line bg-surface p-4 shadow-sm transition hover:border-primary/30 hover:shadow-soft">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h3 class="break-words text-sm font-bold text-txt">{{ $service->provider_service_name ?: __('Unnamed service') }}</h3>
                                    <p class="mt-1 truncate text-[11px] text-muted">{{ $service->provider_name }} · #{{ $service->provider_product_code }}</p>
                                </div>
                                <span class="shrink-0 rounded-full bg-warning/10 px-2 py-1 text-[10px] font-bold text-warning">{{ __('Draft') }}</span>
                            </div>
                            <div class="flex flex-wrap gap-1.5">
                                <span class="rounded-full bg-line/40 px-2 py-1 text-[11px] font-semibold text-txt">{{ $service->platform ? \Illuminate\Support\Str::headline($service->platform) : __('Unclassified') }}</span>
                                <span class="rounded-full bg-line/40 px-2 py-1 text-[11px] font-semibold text-txt">{{ \Illuminate\Support\Str::headline((string) $service->service_type) }}</span>
                            </div>
                            <dl class="grid grid-cols-2 gap-3 border-t border-line pt-3 text-xs">
                                <div>
                                    <dt class="text-muted">{{ __('Provider rate / :units', ['units' => number_format((int) $service->cost_per_units)]) }}</dt>
                                    <dd class="mt-0.5 font-bold tabular-nums text-txt">{{ $service->currency_code }} {{ $service->provider_cost }}</dd>
                                </div>
                                <div>
                                    <dt class="text-muted">{{ __('Quantity range') }}</dt>
                                    <dd class="mt-0.5 font-bold tabular-nums text-txt">{{ number_format((int) $service->min_quantity) }}–{{ number_format((int) $service->max_quantity) }}</dd>
                                </div>
                                <div class="col-span-2 text-[11px] leading-relaxed text-muted">
                                    {{ \Illuminate\Support\Str::headline($service->policy_status) }} · {{ \Illuminate\Support\Str::headline($service->test_status) }} · {{ $service->is_active ? __('Mapping active') : __('Mapping inactive') }}
                                </div>
                            </dl>
                        </article>
                    @empty
                        <p class="rounded-xl border border-dashed border-line p-6 text-center text-sm text-muted sm:col-span-2 xl:col-span-3">{{ __('No imported services match this search.') }}</p>
                    @endforelse
                </div>
                <x-marketplace.pagination :paginator="$previewMappings" />
            </div>
        </section>
    @elseif ($closed)
        <x-ui.empty-state icon="lock" :title="__('Ordering is not open yet')" :text="$closed" />
    @elseif ($platforms->isEmpty())
        <x-ui.empty-state icon="rocket" :title="__('No services available yet')" :text="__('Services appear here once they are reviewed and approved. Please check back soon.')" />
    @else
        @php
            $stepComplete = [
                1 => $platform !== '',
                2 => $type !== '',
                3 => $selected !== null,
            ];
        @endphp
        <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-start">
            <div class="space-y-4">
                <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft" aria-labelledby="boost-step-platform">
                    <div class="flex items-start gap-3">
                        <span @class(['grid size-8 shrink-0 place-items-center rounded-full text-xs font-extrabold', 'bg-primary text-primary-foreground' => $stepComplete[1], 'bg-primary-soft text-primary ring-2 ring-primary/20' => ! $stepComplete[1]])>
                            @if ($stepComplete[1]) <x-lucide-check class="size-4" aria-hidden="true" /> @else 1 @endif
                        </span>
                        <div>
                            <h2 id="boost-step-platform" class="text-sm font-extrabold text-txt">{{ __('Choose a platform') }}</h2>
                            <p class="mt-0.5 text-xs text-muted">{{ __('Where would you like to grow your audience?') }}</p>
                        </div>
                    </div>
                    <div class="mt-4 grid grid-cols-2 gap-2.5 sm:grid-cols-3 xl:grid-cols-4">
                        @foreach ($platforms as $item)
                            <button type="button" wire:key="boost-platform-{{ $item->code }}" wire:click="selectPlatform('{{ $item->code }}')" aria-pressed="{{ $platform === $item->code ? 'true' : 'false' }}"
                                @class(['flex min-h-20 flex-col items-center justify-center gap-2 rounded-2xl border p-3 text-center transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40', 'border-primary bg-primary-soft ring-1 ring-primary/20' => $platform === $item->code, 'border-line bg-surface hover:border-primary/40 hover:bg-surface-2' => $platform !== $item->code])>
                                <x-boost.mark :model="$item" size="size-8" />
                                <span class="text-xs font-bold text-txt">{{ $item->name }}</span>
                            </button>
                        @endforeach
                    </div>
                </section>

                <section @class(['rounded-3xl border border-line bg-surface p-5 shadow-soft transition-opacity', 'pointer-events-none opacity-50' => $platform === '']) aria-labelledby="boost-step-type">
                    <div class="flex items-start gap-3">
                        <span @class(['grid size-8 shrink-0 place-items-center rounded-full text-xs font-extrabold', 'bg-primary text-primary-foreground' => $stepComplete[2], 'bg-primary-soft text-primary ring-2 ring-primary/20' => ! $stepComplete[2] && $platform !== '', 'bg-surface-2 text-muted' => $platform === ''])>
                            @if ($stepComplete[2]) <x-lucide-check class="size-4" aria-hidden="true" /> @else 2 @endif
                        </span>
                        <div>
                            <h2 id="boost-step-type" class="text-sm font-extrabold text-txt">{{ __('What do you want to grow?') }}</h2>
                            <p class="mt-0.5 text-xs text-muted">{{ $platform !== '' ? __('Choose an engagement type to see matching services.') : __('Choose a platform first.') }}</p>
                        </div>
                    </div>
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach ($types as $serviceType => $count)
                            <button type="button" wire:key="boost-type-{{ $serviceType }}" wire:click="selectType('{{ $serviceType }}')" aria-pressed="{{ $type === $serviceType ? 'true' : 'false' }}"
                                @class(['inline-flex min-h-10 items-center gap-2 rounded-xl border px-3.5 text-xs font-bold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40', 'border-primary bg-primary-soft text-primary' => $type === $serviceType, 'border-line bg-surface text-txt hover:border-primary/40' => $type !== $serviceType])>
                                @php
                                    $serviceTypeMeta = \App\Support\Boost\ServiceTypeMeta::for($serviceType);
                                @endphp
                                <x-dynamic-component :component="'lucide-'.$serviceTypeMeta['icon']" class="size-4 shrink-0" aria-hidden="true" />
                                <span>{{ $serviceTypeMeta['label'] }}</span>
                                <span class="rounded-full bg-surface-2 px-1.5 py-0.5 text-[10px] tabular-nums text-muted">{{ $count }}</span>
                            </button>
                        @endforeach
                        @if ($platform !== '' && $types === [])
                            <p class="text-xs text-muted">{{ __('No services are available for this platform yet.') }}</p>
                        @endif
                    </div>
                </section>

                <section @class(['rounded-3xl border border-line bg-surface p-5 shadow-soft transition-opacity', 'pointer-events-none opacity-50' => $type === '']) aria-labelledby="boost-step-service">
                    <div class="flex items-start gap-3">
                        <span @class(['grid size-8 shrink-0 place-items-center rounded-full text-xs font-extrabold', 'bg-primary text-primary-foreground' => $stepComplete[3], 'bg-primary-soft text-primary ring-2 ring-primary/20' => ! $stepComplete[3] && $type !== '', 'bg-surface-2 text-muted' => $type === ''])>
                            @if ($stepComplete[3]) <x-lucide-check class="size-4" aria-hidden="true" /> @else 3 @endif
                        </span>
                        <div>
                            <h2 id="boost-step-service" class="text-sm font-extrabold text-txt">{{ __('Choose a service') }}</h2>
                            <p class="mt-0.5 text-xs text-muted">{{ __('Compare price, quantity limits and guarantees.') }}</p>
                        </div>
                    </div>
                    <div class="mt-4 space-y-2.5">
                        @forelse ($list as $item)
                            @php
                                $perThousand = (string) \App\Support\Marketplace\MoneyMath::decimal(\App\Support\Marketplace\MoneyMath::normalize($item->price))->multipliedBy(1000)->toScale(2, \Brick\Math\RoundingMode::Up);
                            @endphp
                            <button type="button" wire:key="boost-service-{{ $item->id }}" wire:click="selectService({{ $item->id }})" aria-pressed="{{ $serviceId === (int) $item->id ? 'true' : 'false' }}"
                                @class(['w-full rounded-2xl border p-4 text-left transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40', 'border-primary bg-primary-soft ring-1 ring-primary/20' => $serviceId === (int) $item->id, 'border-line bg-surface hover:border-primary/40 hover:bg-surface-2' => $serviceId !== (int) $item->id])>
                                <span class="flex items-start justify-between gap-3">
                                    <span class="min-w-0">
                                        <span class="flex flex-wrap items-center gap-2">
                                            <span class="text-sm font-extrabold text-txt">{{ $item->title }}</span>
                                            @if ($item->is_featured)
                                                <span class="inline-flex items-center gap-1 rounded-full bg-warning/10 px-2 py-0.5 text-[10px] font-bold text-warning"><x-lucide-star class="size-3" aria-hidden="true" /> {{ __('Popular') }}</span>
                                            @endif
                                        </span>
                                        @if ($item->summary)
                                            <span class="mt-1 block text-xs leading-relaxed text-muted">{{ $item->summary }}</span>
                                        @endif
                                        <span class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[11px] text-muted">
                                            @if ($item->delivery_estimate)
                                                <span class="inline-flex items-center gap-1.5"><x-lucide-clock class="size-3.5" aria-hidden="true" /> {{ $item->delivery_estimate }}</span>
                                            @endif
                                            <span class="inline-flex items-center gap-1.5 tabular-nums"><x-lucide-arrow-left-right class="size-3.5" aria-hidden="true" /> {{ number_format((int) $item->min_quantity) }}–{{ $item->max_quantity ? number_format((int) $item->max_quantity) : '—' }}</span>
                                            @if ($item->refill_supported)
                                                <span class="inline-flex items-center gap-1.5 text-success"><x-lucide-shield-check class="size-3.5" aria-hidden="true" /> {{ $item->guarantee_days ? __(':days-day refill', ['days' => $item->guarantee_days]) : __('Refill available') }}</span>
                                            @endif
                                            @if ($item->cancel_supported)
                                                <span class="inline-flex items-center gap-1.5"><x-lucide-circle-check class="size-3.5" aria-hidden="true" /> {{ __('Cancellable') }}</span>
                                            @endif
                                        </span>
                                    </span>
                                    <span class="shrink-0 text-right">
                                        <span class="block text-sm font-extrabold tabular-nums text-txt">{{ \App\Support\Marketplace\MoneyFormatter::format($perThousand, $item->currency_code) }}</span>
                                        <span class="block text-[10px] text-muted">{{ __('per 1,000') }}</span>
                                    </span>
                                </span>
                            </button>
                        @empty
                            <p class="rounded-2xl border border-dashed border-line px-4 py-8 text-center text-xs text-muted">
                                {{ $type !== '' ? __('No services are available for this selection yet.') : __('Choose a platform and engagement type to browse available services.') }}
                            </p>
                        @endforelse
                    </div>
                </section>

                <section @class(['rounded-3xl border border-line bg-surface p-5 shadow-soft transition-opacity', 'pointer-events-none opacity-50' => ! $selected]) aria-labelledby="boost-step-target">
                    <div class="flex items-start gap-3">
                        <span @class(['grid size-8 shrink-0 place-items-center rounded-full text-xs font-extrabold', 'bg-primary-soft text-primary ring-2 ring-primary/20' => $selected, 'bg-surface-2 text-muted' => ! $selected])>4</span>
                        <div>
                            <h2 id="boost-step-target" class="text-sm font-extrabold text-txt">{{ __('Target and quantity') }}</h2>
                            <p class="mt-0.5 text-xs text-muted">{{ __('Add the public profile or post link and choose a quantity.') }}</p>
                        </div>
                    </div>
                    <div class="mt-4 space-y-4">
                        <div class="space-y-1.5">
                            <label for="boost-link" class="text-xs font-bold text-txt">{{ __('Profile or post link') }} <span class="text-danger">*</span></label>
                            <input id="boost-link" type="url" inputmode="url" autocomplete="url" wire:model.blur="link" placeholder="https://"
                                class="w-full rounded-xl border border-line bg-surface px-3.5 py-2.5 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                            <p class="text-[11px] italic text-muted">{{ __('Use a public link. Never share your password or login codes.') }}</p>
                        </div>
                        <div class="space-y-1.5">
                            <label for="boost-quantity" class="text-xs font-bold text-txt">{{ __('Quantity') }} <span class="text-danger">*</span></label>
                            <div class="flex flex-wrap items-center gap-2">
                                <input id="boost-quantity" type="number" min="{{ $selected?->min_quantity ?? 1 }}" @if ($selected?->max_quantity) max="{{ $selected->max_quantity }}" @endif wire:model.live.debounce.400ms="quantity"
                                    class="w-full rounded-xl border border-line bg-surface px-3.5 py-2.5 text-sm tabular-nums text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 sm:w-44">
                                @if ($selected)
                                    @foreach ([1, 5, 10, 50] as $multiplier)
                                        @php
                                            $suggestedQuantity = (int) $selected->min_quantity * $multiplier;
                                        @endphp
                                        @continue($selected->max_quantity && $suggestedQuantity > $selected->max_quantity)
                                        <button type="button" wire:click="$set('quantity', {{ $suggestedQuantity }})" class="inline-flex min-h-10 items-center rounded-xl border border-line bg-surface px-3 text-xs font-bold tabular-nums text-txt transition hover:border-primary/40">{{ number_format($suggestedQuantity) }}</button>
                                    @endforeach
                                @endif
                            </div>
                            @if ($selected)
                                <p class="text-[11px] tabular-nums text-muted">{{ __('Minimum :min · Maximum :max', ['min' => number_format((int) $selected->min_quantity), 'max' => $selected->max_quantity ? number_format((int) $selected->max_quantity) : '—']) }}</p>
                            @endif
                        </div>
                        <label class="flex cursor-pointer items-start gap-2.5 rounded-xl bg-surface-2/70 p-3.5 text-xs leading-relaxed text-muted">
                            <input type="checkbox" wire:model="acknowledged" class="mt-0.5 size-4 rounded border-line accent-[var(--primary)]">
                            <span>{{ __('I confirm this request follows the platform’s rules and is not intended to mislead other users.') }}</span>
                        </label>
                    </div>
                </section>
            </div>

            <aside class="lg:sticky lg:top-24">
                <div class="overflow-hidden rounded-3xl border border-line bg-surface shadow-soft">
                    <div class="border-b border-line px-5 py-4">
                        <h2 class="text-[11px] font-extrabold uppercase tracking-wider text-muted">{{ __('Order summary') }}</h2>
                    </div>
                    @if ($selected)
                        <div class="space-y-4 p-5">
                            <div class="flex items-center gap-3">
                                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-surface-2"><x-boost.mark :model="$platforms->firstWhere('code', $platform)" size="size-6" /></span>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-extrabold text-txt">{{ $selected->title }}</p>
                                    <p class="text-xs text-muted">{{ $platforms->firstWhere('code', $platform)?->name }} · {{ \App\Support\Boost\ServiceTypeMeta::for($selected->service_type)['label'] }}</p>
                                </div>
                            </div>
                            <dl class="space-y-2.5 text-xs">
                                <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Quantity') }}</dt><dd class="font-semibold tabular-nums text-txt">{{ $quote ? number_format($quote->quantity) : '—' }}</dd></div>
                                <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Price per 1,000') }}</dt><dd class="font-semibold tabular-nums text-txt">{{ \App\Support\Marketplace\MoneyFormatter::format((string) \App\Support\Marketplace\MoneyMath::decimal(\App\Support\Marketplace\MoneyMath::normalize($selected->price))->multipliedBy(1000)->toScale(2, \Brick\Math\RoundingMode::Up), $selected->currency_code) }}</dd></div>
                            </dl>
                            <div class="h-px bg-line"></div>
                            <div class="flex items-end justify-between gap-3">
                                <span class="text-xs font-bold text-muted">{{ __('Total') }}</span>
                                <span class="text-2xl font-extrabold tracking-tight tabular-nums text-txt">{{ $quote ? \App\Support\Marketplace\MoneyFormatter::format($quote->total, $quote->currency) : '—' }}</span>
                            </div>
                            @if ($quote && $balance !== null)
                                <dl class="space-y-2 rounded-xl border border-line bg-surface-2 p-3.5 text-xs">
                                    <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Wallet balance') }}</dt><dd class="font-semibold tabular-nums text-txt">{{ \App\Support\Marketplace\MoneyFormatter::format($balance, $quote->currency) }}</dd></div>
                                    <div class="flex justify-between gap-3">
                                        <dt class="text-muted">{{ __('After this order') }}</dt>
                                        <dd @class(['font-bold tabular-nums', 'text-success' => $enough, 'text-danger' => ! $enough])>
                                            {{ $enough ? \App\Support\Marketplace\MoneyFormatter::format((string) \App\Support\Marketplace\MoneyMath::decimal($balance)->minus(\App\Support\Marketplace\MoneyMath::decimal($quote->total)), $quote->currency) : '—' }}
                                        </dd>
                                    </div>
                                </dl>
                            @endif
                            @if ($quote && $balance === null)
                                <x-ui.alert variant="warning">{{ __('Wallet balance is temporarily unavailable. Please try again shortly.') }}</x-ui.alert>
                            @endif
                            @if ($deficit)
                                <x-ui.alert variant="danger" :title="__('Insufficient balance')">
                                    {{ __('Add :amount to your wallet before placing this order.', ['amount' => \App\Support\Marketplace\MoneyFormatter::format($deficit, $quote->currency)]) }}
                                    <x-slot:actions><a href="{{ route('wallet.deposit.index') }}" wire:navigate>{{ __('Add funds') }}</a></x-slot:actions>
                                </x-ui.alert>
                            @endif
                        </div>
                    @else
                        <div class="flex flex-col items-center px-6 py-10 text-center">
                            <span class="grid size-12 place-items-center rounded-2xl bg-surface-2 text-muted"><x-lucide-rocket class="size-6" aria-hidden="true" /></span>
                            <p class="mt-4 text-sm font-bold text-txt">{{ __('No service selected') }}</p>
                            <p class="mt-1.5 max-w-[15rem] text-xs leading-relaxed text-muted">{{ __('Choose a platform, engagement type and service to see the live price.') }}</p>
                        </div>
                    @endif
                    @if ($quoteError)
                        <div class="px-5 pb-3"><x-ui.alert variant="warning">{{ $quoteError }}</x-ui.alert></div>
                    @endif
                    @if ($error)
                        <div class="px-5 pb-3"><x-ui.alert variant="danger">{{ $error }}</x-ui.alert></div>
                    @endif
                    <div class="space-y-3 px-5 pb-5">
                        <button type="button" wire:click="review" wire:loading.attr="disabled" wire:target="review" @disabled(! $quote || ! $enough || ! $acknowledged)
                            class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-primary px-4 text-sm font-extrabold text-primary-foreground transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 disabled:cursor-not-allowed disabled:opacity-50">
                            <x-lucide-lock-keyhole class="size-4" aria-hidden="true" />
                            <span wire:loading.remove wire:target="review">{{ __('Review order') }}</span>
                            <span wire:loading wire:target="review">{{ __('Preparing review…') }}</span>
                        </button>
                        <p class="text-center text-[11px] leading-relaxed text-muted">{{ __('You will confirm the details before your wallet is charged.') }}</p>
                    </div>
                </div>
            </aside>
        </div>

        @if ($confirming && $selected && $quote)
            <div class="!m-0 fixed inset-0 z-[120] flex items-end justify-center sm:items-center sm:p-4" role="presentation">
                <button type="button" wire:click="cancelReview" aria-label="{{ __('Close order review') }}" class="absolute inset-0 bg-black/55 backdrop-blur-sm"></button>
                <section role="dialog" aria-modal="true" aria-labelledby="boost-confirm-title" class="relative flex max-h-[100dvh] w-full max-w-lg flex-col overflow-hidden rounded-t-3xl border border-line bg-surface shadow-lift sm:max-h-[calc(100dvh-2rem)] sm:rounded-3xl">
                    <header class="flex shrink-0 items-start justify-between gap-4 border-b border-line px-5 py-4 sm:px-6">
                        <div>
                            <h2 id="boost-confirm-title" class="text-base font-extrabold text-txt">{{ __('Confirm your order') }}</h2>
                            <p class="mt-1 text-xs text-muted">{{ __('Review your details. The total is held from your wallet when you confirm.') }}</p>
                        </div>
                        <button type="button" wire:click="cancelReview" aria-label="{{ __('Close') }}" class="grid size-9 shrink-0 place-items-center rounded-full bg-surface-2 text-txt transition hover:bg-surface-3"><x-lucide-x class="size-4" aria-hidden="true" /></button>
                    </header>
                    <div class="min-h-0 flex-1 space-y-4 overflow-y-auto p-5 sm:p-6">
                        <dl class="divide-y divide-line rounded-2xl border border-line bg-surface-2/50 text-xs">
                            @foreach ([
                                __('Platform') => $platforms->firstWhere('code', $platform)?->name,
                                __('Service') => $selected->title,
                                __('Target') => $link,
                                __('Quantity') => number_format((int) $quantity),
                                __('Wallet charge') => \App\Support\Marketplace\MoneyFormatter::format($quote->total, $quote->currency),
                            ] as $label => $value)
                                <div class="flex items-start justify-between gap-4 px-4 py-3">
                                    <dt class="shrink-0 text-muted">{{ $label }}</dt>
                                    <dd class="max-w-[70%] break-all text-right font-bold text-txt">{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                        <x-ui.alert variant="info">
                            {{ __('If the provider cannot deliver the full quantity, the undelivered portion is returned to your wallet. Delivery times are estimates.') }}
                        </x-ui.alert>
                    </div>
                    <footer class="flex shrink-0 gap-2 bg-surface px-5 pb-4 pt-2 sm:px-6 sm:pb-5">
                        <button type="button" wire:click="cancelReview" class="inline-flex min-h-11 flex-1 items-center justify-center rounded-xl border border-line bg-surface px-4 text-xs font-extrabold text-txt transition hover:bg-surface-2">{{ __('Go back') }}</button>
                        <button type="button" wire:click="place" wire:loading.attr="disabled" wire:target="place" class="inline-flex min-h-11 flex-1 items-center justify-center gap-2 rounded-xl bg-primary px-4 text-xs font-extrabold text-primary-foreground transition hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-50">
                            <span wire:loading.remove wire:target="place" class="inline-flex items-center gap-2"><x-lucide-check class="size-4" aria-hidden="true" /> {{ __('Pay :amount', ['amount' => \App\Support\Marketplace\MoneyFormatter::format($quote->total, $quote->currency)]) }}</span>
                            <span wire:loading wire:target="place">{{ __('Placing order…') }}</span>
                        </button>
                    </footer>
                </section>
            </div>
        @endif
    @endif
</div>
