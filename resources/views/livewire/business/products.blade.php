@php
    $statusLabels = [
        'draft' => __('Draft'),
        'pending_review' => __('Under review'),
        'active' => __('Active'),
        'paused' => __('Paused'),
        'sold_out' => __('Sold out'),
        'rejected' => __('Needs changes'),
        'archived' => __('Archived'),
    ];
    $statusTones = [
        'draft' => 'bg-surface-2 text-muted',
        'pending_review' => 'bg-warning-soft text-warning-ink',
        'active' => 'bg-success-soft text-success-ink',
        'paused' => 'bg-info-soft text-info-ink',
        'sold_out' => 'bg-surface-2 text-muted',
        'rejected' => 'bg-danger-soft text-danger-ink',
        'archived' => 'bg-surface-2 text-muted',
    ];
    $hasFilters = $search !== '' || $status !== 'all' || $category !== '';
@endphp

<div class="space-y-6">
    <header class="relative isolate overflow-hidden rounded-[2rem] bg-gradient-to-br from-primary-deep via-primary to-primary-hover px-5 py-7 text-white shadow-soft sm:px-8 sm:py-9 lg:px-10">
        <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
            <div class="absolute -right-48 top-1/2 size-[28rem] -translate-y-1/2 rounded-full border border-white/10">
                <div class="absolute inset-8 rounded-full border border-white/10"></div>
                <div class="absolute inset-16 rounded-full border border-white/10"></div>
                <div class="absolute inset-24 rounded-full border border-white/10"></div>
            </div>
            <div class="absolute -right-20 -top-32 size-80 rounded-full bg-white/10 blur-3xl"></div>
            <div class="absolute -bottom-36 left-1/3 size-72 rounded-full bg-emerald-300/10 blur-3xl"></div>
        </div>

        <div class="relative flex flex-wrap items-end justify-between gap-6">
            <div class="max-w-2xl">
                <p class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-wide text-white">
                    <flux:icon.shopping-bag class="size-3.5" />
                    {{ __('Business workspace') }}
                </p>
                <h1 class="mt-4 text-3xl font-extrabold leading-[1.06] tracking-tight text-white sm:text-4xl">{{ __('Products and services') }}</h1>
                <p class="mt-3 max-w-xl text-sm leading-relaxed text-white/80 sm:text-base">{{ __('Create products for your store, manage listing status, and keep your customer offers up to date.') }}</p>
            </div>

            <a href="{{ route('seller.products.create') }}" wire:navigate class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-white px-4 text-xs font-extrabold text-primary-deep transition hover:bg-white/90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                <flux:icon.plus class="size-4" />
                {{ __('Create product') }}
            </a>
        </div>
    </header>

    @if (session('status'))
        <x-ui.alert variant="success" title="{{ __('Changes saved') }}" icon="check">
            {{ session('status') }}
        </x-ui.alert>
    @endif

    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="{{ __('Listing summary') }}">
        @foreach ([
            ['all', __('All listings'), $totalCount, 'bg-primary-soft text-primary', 'boxes'],
            ['active', __('Active'), (int) $statusCounts->get('active', 0), 'bg-success-soft text-success-ink', 'circle-check'],
            ['draft', __('Drafts'), (int) $statusCounts->get('draft', 0), 'bg-surface-2 text-muted', 'file-text'],
            ['pending_review', __('Under review'), (int) $statusCounts->get('pending_review', 0), 'bg-warning-soft text-warning-ink', 'clock'],
        ] as [$filter, $label, $count, $iconTone, $icon])
            <button type="button" wire:key="product-summary-{{ $filter }}" wire:click="filterStatus('{{ $filter }}')" @class([
                'group flex min-h-24 items-center gap-3 rounded-2xl border bg-surface p-4 text-left shadow-soft transition hover:border-primary/40 hover:shadow-lift focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40',
                'border-primary/40 ring-1 ring-primary/15' => $status === $filter,
                'border-line' => $status !== $filter,
            ])>
                <span class="grid size-10 shrink-0 place-items-center rounded-xl {{ $iconTone }}"><x-dynamic-component :component="'lucide-'.$icon" class="size-5" aria-hidden="true" /></span>
                <span class="min-w-0">
                    <span class="block text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ $label }}</span>
                    <span class="mt-1 block text-2xl font-extrabold tabular-nums text-txt">{{ number_format($count) }}</span>
                </span>
            </button>
        @endforeach
    </section>

    <section class="space-y-4" aria-labelledby="product-list-title">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 id="product-list-title" class="text-base font-extrabold tracking-tight text-txt">{{ __('Your listings') }}</h2>
                <p class="mt-1 text-xs text-muted" aria-live="polite">{{ trans_choice(':count product or service|:count products and services', $products->total(), ['count' => number_format($products->total())]) }}</p>
            </div>
            @if ($products->total() > 0)
                <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-surface-2 px-3 py-1.5 text-[10px] font-bold text-muted">
                    <flux:icon.cube class="size-3.5 text-primary" />
                    {{ trans_choice(':count total listing|:count total listings', $totalCount, ['count' => number_format($totalCount)]) }}
                </span>
            @endif
        </div>

        <div class="grid gap-3 rounded-2xl border border-line bg-surface p-3 shadow-soft sm:grid-cols-2 xl:grid-cols-[minmax(14rem,1fr)_12rem_12rem_12rem]">
            <label class="relative min-w-0">
                <span class="sr-only">{{ __('Search your products') }}</span>
                <flux:icon.magnifying-glass class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-muted" />
                <input type="search" wire:model.live.debounce.350ms="search" maxlength="80" placeholder="{{ __('Search your listings') }}" aria-label="{{ __('Search your products') }}" class="h-11 w-full rounded-xl border border-line bg-surface-2 pl-10 pr-3 text-sm font-medium text-txt outline-none transition placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20">
            </label>

            <label>
                <span class="sr-only">{{ __('Filter by status') }}</span>
                <select wire:model.live="status" aria-label="{{ __('Filter by status') }}" class="h-11 w-full rounded-xl border border-line bg-surface-2 px-3 text-xs font-bold text-txt outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20">
                    <option value="all">{{ __('All statuses') }}</option>
                    @foreach ($statusLabels as $value => $label)
                        <option value="{{ $value }}">{{ $label }} · {{ number_format((int) $statusCounts->get($value, 0)) }}</option>
                    @endforeach
                </select>
            </label>

            <label>
                <span class="sr-only">{{ __('Filter by category') }}</span>
                <select wire:model.live="category" aria-label="{{ __('Filter by category') }}" class="h-11 w-full rounded-xl border border-line bg-surface-2 px-3 text-xs font-bold text-txt outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20">
                    <option value="">{{ __('All categories') }}</option>
                    @foreach ($categories as $item)
                        <option value="{{ $item->slug }}">{{ $item->name }}</option>
                    @endforeach
                </select>
            </label>

            <label>
                <span class="sr-only">{{ __('Sort listings') }}</span>
                <select wire:model.live="sort" aria-label="{{ __('Sort listings') }}" class="h-11 w-full rounded-xl border border-line bg-surface-2 px-3 text-xs font-bold text-txt outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20">
                    <option value="updated">{{ __('Recently updated') }}</option>
                    <option value="title">{{ __('Name: A to Z') }}</option>
                    <option value="price_asc">{{ __('Price: low to high') }}</option>
                    <option value="price_desc">{{ __('Price: high to low') }}</option>
                    <option value="sales">{{ __('Most sales') }}</option>
                </select>
            </label>
        </div>

        <div class="min-h-44" wire:loading.class="opacity-60" wire:target="search,status,category,sort,filterStatus,clearFilters,gotoPage,nextPage,previousPage">
            @if ($products->isEmpty())
                <div class="flex min-h-64 flex-col items-center justify-center rounded-3xl border border-dashed border-line bg-surface px-5 py-10 text-center">
                    <span class="grid size-14 place-items-center rounded-2xl bg-primary-soft text-primary">
                        <flux:icon.shopping-bag class="size-6" />
                    </span>
                    <h3 class="mt-4 text-base font-extrabold text-txt">{{ $hasFilters ? __('No listings match these filters') : __('Your storefront is ready for its first listing') }}</h3>
                    <p class="mt-1 max-w-md text-sm leading-relaxed text-muted">{{ $hasFilters ? __('Try changing your search or filters to find what you are looking for.') : __('Create a draft listing now. You can finish its details before submitting it for review.') }}</p>
                    @if ($hasFilters)
                        <button type="button" wire:click="clearFilters" class="mt-5 inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border border-line bg-surface px-4 text-xs font-extrabold text-txt transition hover:border-primary/40 hover:bg-primary/5">
                            <flux:icon.x-mark class="size-4" />
                            {{ __('Clear filters') }}
                        </button>
                    @else
                        <a href="{{ route('seller.products.create') }}" wire:navigate class="mt-5 inline-flex min-h-10 items-center justify-center gap-2 rounded-xl bg-primary px-4 text-xs font-extrabold text-primary-foreground transition hover:bg-primary-hover">
                            <flux:icon.plus class="size-4" />
                            {{ __('Create your first product') }}
                        </a>
                    @endif
                </div>
            @else
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($products as $product)
                        @php
                            $productImage = \App\Support\Marketplace\MarketplaceMedia::forRow($product);
                            $productStatus = $statusLabels[$product->status] ?? __(ucfirst(str_replace('_', ' ', $product->status)));
                            $productStatusTone = $statusTones[$product->status] ?? 'bg-surface-2 text-muted';
                        @endphp
                        <article wire:key="seller-product-{{ $product->getKey() }}" class="group overflow-hidden rounded-2xl border border-line bg-surface shadow-soft transition hover:-translate-y-0.5 hover:border-primary/30 hover:shadow-lift">
                            <div class="relative aspect-[16/10] overflow-hidden bg-surface-2">
                                @if ($productImage)
                                    <img src="{{ $productImage }}" alt="{{ $product->image_alt ?: $product->title }}" class="size-full object-cover transition duration-300 group-hover:scale-[1.02]" loading="lazy">
                                @else
                                    <div class="grid size-full place-items-center bg-gradient-to-br from-primary-soft via-surface-2 to-surface">
                                        <span class="grid size-14 place-items-center rounded-2xl bg-surface/80 text-primary shadow-soft"><flux:icon.cube class="size-7" /></span>
                                    </div>
                                @endif
                                <span class="absolute left-3 top-3 inline-flex items-center rounded-full px-2.5 py-1 text-[10px] font-extrabold shadow-sm {{ $productStatusTone }}">{{ $productStatus }}</span>
                            </div>

                            <div class="space-y-3 p-4">
                                <div class="min-w-0">
                                    <p class="truncate text-[10px] font-extrabold uppercase tracking-wider text-primary">{{ $product->category?->name ?? __('Product') }}</p>
                                    <h3 class="mt-1 truncate text-sm font-extrabold text-txt" title="{{ $product->title }}">{{ $product->title }}</h3>
                                    <p class="mt-1 min-h-8 text-xs leading-relaxed text-muted">{{ \Illuminate\Support\Str::limit((string) $product->summary, 90) ?: __('Add a short description to help customers understand this listing.') }}</p>
                                </div>

                                @if ($product->status === 'rejected' && $product->rejection_reason)
                                    <p class="rounded-xl border border-danger/20 bg-danger-soft px-3 py-2 text-[11px] leading-relaxed text-danger-ink">{{ $product->rejection_reason }}</p>
                                @endif

                                <div class="flex items-end justify-between gap-3 border-t border-line pt-3">
                                    <span class="min-w-0">
                                        <span class="block text-[10px] font-bold text-muted">{{ __('Price') }}</span>
                                        <span class="mt-0.5 block truncate text-base font-extrabold tabular-nums text-txt">{{ \App\Support\Marketplace\MoneyFormatter::format($product->price, $product->currency_code) }}</span>
                                    </span>
                                    <span class="shrink-0 text-right">
                                        <span class="block text-[10px] font-bold text-muted">{{ __('Sales') }}</span>
                                        <span class="mt-0.5 block text-sm font-extrabold tabular-nums text-txt">{{ number_format((int) $product->sales_count) }}</span>
                                    </span>
                                </div>
                                <a href="{{ route('seller.products.edit', ['product' => $product->getKey()]) }}" wire:navigate class="inline-flex min-h-9 w-full items-center justify-center gap-2 rounded-xl border border-line bg-surface px-3 text-xs font-extrabold text-txt transition hover:border-primary/40 hover:bg-primary/5 hover:text-primary">
                                    <flux:icon.pencil-square class="size-4" />
                                    {{ __('Edit listing') }}
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>

                <x-marketplace.pagination :paginator="$products" />
            @endif
        </div>
    </section>

</div>
