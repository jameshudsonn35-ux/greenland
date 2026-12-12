<div class="mx-auto w-full max-w-6xl space-y-6">
    <header class="relative isolate overflow-hidden rounded-[2rem] bg-gradient-to-br from-primary-deep via-primary to-primary-hover px-5 py-7 text-white shadow-soft sm:px-8 sm:py-9">
        <div class="pointer-events-none absolute -right-20 -top-24 size-72 rounded-full border border-white/10" aria-hidden="true">
            <div class="absolute inset-8 rounded-full border border-white/10"></div>
            <div class="absolute inset-16 rounded-full border border-white/10"></div>
        </div>
        <div class="relative flex flex-wrap items-end justify-between gap-5">
            <div class="max-w-2xl space-y-4 sm:space-y-5">
                <a href="{{ route('seller.products.index') }}" wire:navigate class="inline-flex items-center gap-2 rounded-xl border border-white/15 bg-white/10 px-3 py-2 text-xs font-bold text-white/85 transition-colors hover:border-white/30 hover:bg-white/15 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                    <flux:icon.arrow-left class="size-4" />
                    {{ __('Back to products') }}
                </a>
                <div>
                    <h1 class="text-3xl font-extrabold leading-tight tracking-tight sm:text-4xl">
                        {{ $product ? __('Edit your listing') : __('Create a product listing') }}
                    </h1>
                    <p class="mt-2 max-w-xl text-sm leading-relaxed text-white/80">
                        {{ __('Add the details customers need to make a confident choice. We will guide you through each part.') }}
                    </p>
                </div>
            </div>
            <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3.5 py-2 text-xs font-bold text-white">
                <flux:icon.shield-check class="size-4" />
                {{ __('Reviewed before it goes live') }}
            </span>
        </div>
    </header>

    <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_19rem]">
        <form wire:submit="save" class="min-w-0 space-y-5">
            <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-6" aria-labelledby="listing-basics-title">
                <div class="mb-5 flex items-start gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary-soft text-primary"><span class="text-sm font-extrabold">1</span></span>
                    <div>
                        <h2 id="listing-basics-title" class="text-base font-extrabold tracking-tight">{{ __('Tell customers what you offer') }}</h2>
                        <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('A clear name and useful description make your listing easier to understand.') }}</p>
                    </div>
                </div>

                <div class="space-y-4">
                    <div>
                        <label for="product_title" class="mb-1.5 block text-xs font-bold text-txt">{{ __('Product name') }} <span class="text-danger">*</span></label>
                        <input id="product_title" type="text" wire:model="title" maxlength="120" required autofocus autocomplete="off" placeholder="{{ __('Example: 12-month design software licence') }}" class="h-12 w-full rounded-xl border border-line bg-surface-2 px-3.5 text-sm font-semibold text-txt outline-none transition placeholder:font-normal placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20">
                        @error('title')<p class="mt-1.5 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="product_summary" class="mb-1.5 block text-xs font-bold text-txt">{{ __('Short summary') }} <span class="font-normal text-muted">({{ __('optional') }})</span></label>
                        <input id="product_summary" type="text" wire:model="summary" maxlength="300" placeholder="{{ __('One sentence that explains the main benefit') }}" class="h-12 w-full rounded-xl border border-line bg-surface-2 px-3.5 text-sm text-txt outline-none transition placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20">
                        <p class="mt-1.5 text-[11px] text-muted">{{ __('This appears near your product name on the marketplace.') }}</p>
                        @error('summary')<p class="mt-1.5 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="product_description" class="mb-1.5 block text-xs font-bold text-txt">{{ __('Full description') }} <span class="font-normal text-muted">({{ __('optional') }})</span></label>
                        <textarea id="product_description" wire:model="description" rows="5" maxlength="10000" placeholder="{{ __('Explain what is included, who it is for, and anything a customer should know before ordering.') }}" class="w-full resize-y rounded-xl border border-line bg-surface-2 px-3.5 py-3 text-sm leading-relaxed text-txt outline-none transition placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20"></textarea>
                        <p class="mt-1.5 text-[11px] text-muted">{{ __('Be specific and accurate. Do not include passwords or private customer information.') }}</p>
                        @error('description')<p class="mt-1.5 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>

            <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-6" aria-labelledby="listing-category-title">
                <div class="mb-5 flex items-start gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-info-soft text-info-ink"><span class="text-sm font-extrabold">2</span></span>
                    <div>
                        <h2 id="listing-category-title" class="text-base font-extrabold tracking-tight">{{ __('Choose the right category') }}</h2>
                        <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('Category details help customers compare similar offers.') }}</p>
                    </div>
                </div>

                <div>
                    <label for="product_category" class="mb-1.5 block text-xs font-bold text-txt">{{ __('Category') }} <span class="text-danger">*</span></label>
                    <select id="product_category" wire:model.live="categoryId" required class="h-12 w-full rounded-xl border border-line bg-surface-2 px-3.5 text-sm font-semibold text-txt outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20">
                        <option value="">{{ __('Choose the closest match') }}</option>
                        @foreach ($categories as $categoryOption)
                            <option wire:key="product-category-{{ $categoryOption->id }}" value="{{ $categoryOption->id }}">{{ $categoryOption->name }}</option>
                        @endforeach
                    </select>
                    @error('categoryId')<p class="mt-1.5 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
                </div>

                @if ($categoryNeedsKyc && ! $businessKycApproved)
                    <div class="mt-4 flex items-start gap-3 rounded-2xl border border-warning/30 bg-warning-soft p-4 text-warning-ink" role="status">
                        <flux:icon.identification class="mt-0.5 size-5 shrink-0" />
                        <div>
                            <p class="text-xs font-extrabold">{{ __('Business verification is required') }}</p>
                            <p class="mt-1 text-xs leading-relaxed">{{ __('This category requires approved business identity verification before you can submit the listing.') }}</p>
                            <a href="{{ route('seller.onboarding') }}" wire:navigate class="mt-2 inline-flex items-center gap-1 text-xs font-extrabold underline underline-offset-2">{{ __('Continue verification') }} <flux:icon.arrow-up-right class="size-3.5" /></a>
                        </div>
                    </div>
                @endif

                @if ($categoryAttributes->isNotEmpty())
                    <div class="mt-5 rounded-2xl border border-line bg-background/60 p-4 sm:p-5">
                        <div class="mb-4">
                            <h3 class="text-sm font-extrabold">{{ __('Category details') }}</h3>
                            <p class="mt-1 text-xs text-muted">{{ __('These details are specific to your category. Required fields are marked.') }}</p>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            @foreach ($categoryAttributes as $attribute)
                                @php($fieldId = 'product_attribute_'.$attribute->id)
                                <div wire:key="product-attribute-{{ $attribute->id }}">
                                    <label for="{{ $fieldId }}" class="mb-1.5 block text-xs font-bold text-txt">
                                        {{ $attribute->label }}
                                        @if ($attribute->is_required)<span class="text-danger">*</span>@else<span class="font-normal text-muted">({{ __('optional') }})</span>@endif
                                    </label>

                                    @if ($attribute->input_type === 'select')
                                        <select id="{{ $fieldId }}" wire:model="attributeValues.{{ $attribute->id }}" @required($attribute->is_required) class="h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm text-txt outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20">
                                            <option value="">{{ __('Choose an option') }}</option>
                                            @foreach ((array) $attribute->options as $optionValue => $optionLabel)
                                                <option value="{{ $optionValue }}">{{ $optionLabel }}</option>
                                            @endforeach
                                        </select>
                                    @elseif ($attribute->input_type === 'boolean')
                                        <select id="{{ $fieldId }}" wire:model="attributeValues.{{ $attribute->id }}" @required($attribute->is_required) class="h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm text-txt outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20">
                                            <option value="">{{ __('Choose yes or no') }}</option>
                                            <option value="1">{{ __('Yes') }}</option>
                                            <option value="0">{{ __('No') }}</option>
                                        </select>
                                    @elseif ($attribute->input_type === 'country')
                                        <select id="{{ $fieldId }}" wire:model="attributeValues.{{ $attribute->id }}" @required($attribute->is_required) class="h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm text-txt outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20">
                                            <option value="">{{ __('Choose a country') }}</option>
                                            @foreach ($countries as $country)
                                                <option value="{{ $country->iso2 }}">{{ $country->name }}</option>
                                            @endforeach
                                        </select>
                                    @else
                                        <input id="{{ $fieldId }}" type="{{ $attribute->input_type === 'number' ? 'number' : ($attribute->input_type === 'url' ? 'url' : 'text') }}" wire:model="attributeValues.{{ $attribute->id }}" @required($attribute->is_required) @if ($attribute->input_type === 'number') min="0" step="any" @endif placeholder="{{ $attribute->input_type === 'url' ? 'https://' : '' }}" class="h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm text-txt outline-none transition placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20">
                                    @endif

                                    @error('attributeValues.'.$attribute->id)<p class="mt-1.5 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
                                </div>
                            @endforeach
                        </div>
                        @error('attributeValues')<p class="mt-3 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
                    </div>
                @endif
            </section>

            <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-6" aria-labelledby="listing-price-title">
                <div class="mb-5 flex items-start gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-success-soft text-success-ink"><span class="text-sm font-extrabold">3</span></span>
                    <div>
                        <h2 id="listing-price-title" class="text-base font-extrabold tracking-tight">{{ __('Set your price and availability') }}</h2>
                        <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('Choose what customers pay and how many they can order.') }}</p>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="product_price" class="mb-1.5 block text-xs font-bold text-txt">{{ __('Selling price') }} <span class="text-danger">*</span></label>
                        <div class="flex gap-2">
                            <select id="product_currency" wire:model="currencyCode" required aria-label="{{ __('Price currency') }}" class="h-12 w-28 shrink-0 rounded-xl border border-line bg-surface-2 px-2 text-sm font-bold text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                                @foreach ($currencies as $currency)
                                    <option value="{{ $currency->code }}">{{ $currency->code }}</option>
                                @endforeach
                            </select>
                            <input id="product_price" type="number" wire:model="price" min="0.00000001" step="any" inputmode="decimal" required placeholder="0.00" class="h-12 min-w-0 flex-1 rounded-xl border border-line bg-surface-2 px-3 text-sm font-bold text-txt outline-none transition placeholder:font-normal placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20">
                        </div>
                        @error('currencyCode')<p class="mt-1.5 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
                        @error('price')<p class="mt-1.5 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="product_compare_price" class="mb-1.5 block text-xs font-bold text-txt">{{ __('Original price') }} <span class="font-normal text-muted">({{ __('optional') }})</span></label>
                        <input id="product_compare_price" type="number" wire:model="compareAtPrice" min="0" step="any" inputmode="decimal" placeholder="{{ __('Show a discount') }}" class="h-12 w-full rounded-xl border border-line bg-surface-2 px-3.5 text-sm text-txt outline-none transition placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20">
                        <p class="mt-1.5 text-[11px] text-muted">{{ __('Only enter this if it is higher than your selling price.') }}</p>
                        @error('compareAtPrice')<p class="mt-1.5 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
                    </div>

                    <div class="sm:col-span-2 rounded-2xl border border-line bg-background/60 p-4 sm:p-5">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h3 class="text-sm font-extrabold">{{ __('Product options') }} <span class="font-normal text-muted">({{ __('optional') }})</span></h3>
                                <p class="mt-1 max-w-2xl text-xs leading-relaxed text-muted">{{ __('Add options such as size, duration, or package. Buyers will choose an option and see its price. Set the selling price above to your lowest option price.') }}</p>
                            </div>
                            <button type="button" wire:click="addVariant" wire:loading.attr="disabled" wire:target="addVariant" class="inline-flex h-10 w-full shrink-0 items-center justify-center gap-2 rounded-xl border border-primary/25 bg-primary-soft px-4 text-xs font-extrabold text-primary-ink shadow-sm transition hover:border-primary/40 hover:bg-primary/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary disabled:cursor-wait disabled:opacity-60 sm:w-auto">
                                <span class="grid size-7 place-items-center rounded-lg bg-primary text-primary-foreground shadow-sm">
                                    <flux:icon.plus variant="mini" class="!size-3.5" />
                                </span>
                                {{ __('Add option') }}
                            </button>
                        </div>

                        @error('variants')<p class="mt-3 text-xs text-danger" role="alert">{{ $message }}</p>@enderror

                        @if ($variants !== [])
                            <div class="mt-4 space-y-3">
                                @foreach ($variants as $index => $variant)
                                    <div wire:key="product-variant-{{ $variant['id'] ?? 'new-'.$index }}" class="rounded-2xl border border-line bg-surface p-4">
                                        <div class="mb-3 flex items-center justify-between gap-3">
                                            <span class="text-xs font-extrabold text-muted">{{ __('Option :number', ['number' => $index + 1]) }}</span>
                                            <button type="button" wire:click="removeVariant({{ $index }})" class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-bold text-danger hover:bg-danger/10">
                                                <flux:icon.trash class="size-3.5" /> {{ __('Remove') }}
                                            </button>
                                        </div>
                                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                            <div>
                                                <label for="variant_name_{{ $index }}" class="mb-1.5 block text-xs font-bold text-txt">{{ __('Option name') }} <span class="text-danger">*</span></label>
                                                <input id="variant_name_{{ $index }}" type="text" wire:model="variants.{{ $index }}.name" maxlength="120" required placeholder="{{ __('Example: 1 month') }}" class="h-11 w-full rounded-xl border border-line bg-surface-2 px-3 text-sm text-txt outline-none transition placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20">
                                                @error('variants.'.$index.'.name')<p class="mt-1 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
                                            </div>
                                            <div>
                                                <label for="variant_price_{{ $index }}" class="mb-1.5 block text-xs font-bold text-txt">{{ __('Option price') }} <span class="text-danger">*</span></label>
                                                <input id="variant_price_{{ $index }}" type="number" wire:model="variants.{{ $index }}.price" min="0.00000001" step="any" inputmode="decimal" required placeholder="0.00" class="h-11 w-full rounded-xl border border-line bg-surface-2 px-3 text-sm text-txt outline-none transition placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20">
                                                @error('variants.'.$index.'.price')<p class="mt-1 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
                                            </div>
                                            <div>
                                                <label for="variant_stock_{{ $index }}" class="mb-1.5 block text-xs font-bold text-txt">{{ __('Available quantity') }} <span class="font-normal text-muted">({{ __('optional') }})</span></label>
                                                <input id="variant_stock_{{ $index }}" type="number" wire:model="variants.{{ $index }}.stock_quantity" min="0" step="1" placeholder="{{ __('Unlimited') }}" class="h-11 w-full rounded-xl border border-line bg-surface-2 px-3 text-sm text-txt outline-none transition placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20">
                                                @error('variants.'.$index.'.stock_quantity')<p class="mt-1 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
                                            </div>
                                            <div>
                                                <label for="variant_sku_{{ $index }}" class="mb-1.5 block text-xs font-bold text-txt">{{ __('SKU') }} <span class="font-normal text-muted">({{ __('optional') }})</span></label>
                                                <input id="variant_sku_{{ $index }}" type="text" wire:model="variants.{{ $index }}.sku" maxlength="80" placeholder="{{ __('Your internal code') }}" class="h-11 w-full rounded-xl border border-line bg-surface-2 px-3 text-sm text-txt outline-none transition placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20">
                                                @error('variants.'.$index.'.sku')<p class="mt-1 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div>
                        <label for="product_min_quantity" class="mb-1.5 block text-xs font-bold text-txt">{{ __('Minimum order quantity') }}</label>
                        <input id="product_min_quantity" type="number" wire:model="minQuantity" min="1" step="1" required class="h-12 w-full rounded-xl border border-line bg-surface-2 px-3.5 text-sm text-txt outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20">
                        <p class="mt-1.5 text-[11px] text-muted">{{ __('The fewest units a customer can order at once.') }}</p>
                        @error('minQuantity')<p class="mt-1.5 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="product_max_quantity" class="mb-1.5 block text-xs font-bold text-txt">{{ __('Maximum per order') }} <span class="font-normal text-muted">({{ __('optional') }})</span></label>
                        <input id="product_max_quantity" type="number" wire:model="maxQuantity" min="1" step="1" placeholder="{{ __('No maximum') }}" class="h-12 w-full rounded-xl border border-line bg-surface-2 px-3.5 text-sm text-txt outline-none transition placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20">
                        <p class="mt-1.5 text-[11px] text-muted">{{ __('Leave blank if there is no per-order cap.') }}</p>
                        @error('maxQuantity')<p class="mt-1.5 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
                    </div>

                    @if ($variants === [])
                        <div class="sm:col-span-2">
                            <label for="product_stock" class="mb-1.5 block text-xs font-bold text-txt">{{ __('Available quantity') }} <span class="font-normal text-muted">({{ __('optional') }})</span></label>
                            <input id="product_stock" type="number" wire:model="stockQuantity" min="0" step="1" placeholder="{{ __('Leave blank for unlimited availability') }}" class="h-12 w-full rounded-xl border border-line bg-surface-2 px-3.5 text-sm text-txt outline-none transition placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20">
                            <p class="mt-1.5 text-[11px] text-muted">{{ __('Set a number to track availability, or leave blank if you can fulfil any quantity.') }}</p>
                            @error('stockQuantity')<p class="mt-1.5 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
                        </div>
                    @else
                        <p class="sm:col-span-2 rounded-xl bg-primary-soft px-3.5 py-3 text-xs leading-relaxed text-primary-ink">
                            <flux:icon.information-circle class="mr-1 inline size-4 align-[-3px]" />
                            {{ __('Availability is tracked separately for each option above.') }}
                        </p>
                    @endif
                </div>
            </section>

            <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-6" aria-labelledby="listing-delivery-title">
                <div class="mb-5 flex items-start gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-warning-soft text-warning-ink"><span class="text-sm font-extrabold">4</span></span>
                    <div>
                        <h2 id="listing-delivery-title" class="text-base font-extrabold tracking-tight">{{ __('Help buyers know what to expect') }}</h2>
                        <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('Set a delivery estimate and clearly explain any conditions.') }}</p>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="product_platform" class="mb-1.5 block text-xs font-bold text-txt">{{ __('Platform or provider') }} <span class="font-normal text-muted">({{ __('optional') }})</span></label>
                        <input id="product_platform" type="text" wire:model="platform" maxlength="60" placeholder="{{ __('Example: Instagram, Steam, Canva') }}" class="h-12 w-full rounded-xl border border-line bg-surface-2 px-3.5 text-sm text-txt outline-none transition placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20">
                        @error('platform')<p class="mt-1.5 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="product_delivery" class="mb-1.5 block text-xs font-bold text-txt">{{ __('Delivery estimate') }} <span class="font-normal text-muted">({{ __('optional') }})</span></label>
                        <input id="product_delivery" type="text" wire:model="deliveryEstimate" maxlength="60" placeholder="{{ __('Example: Within 2 hours') }}" class="h-12 w-full rounded-xl border border-line bg-surface-2 px-3.5 text-sm text-txt outline-none transition placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20">
                        @error('deliveryEstimate')<p class="mt-1.5 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="product_terms" class="mb-1.5 block text-xs font-bold text-txt">{{ __('Terms and important notes') }} <span class="font-normal text-muted">({{ __('optional') }})</span></label>
                        <textarea id="product_terms" wire:model="terms" rows="4" maxlength="5000" placeholder="{{ __('Describe eligibility, what is not included, cancellation conditions, or other important information.') }}" class="w-full resize-y rounded-xl border border-line bg-surface-2 px-3.5 py-3 text-sm leading-relaxed text-txt outline-none transition placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20"></textarea>
                        @error('terms')<p class="mt-1.5 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>

            <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-6" aria-labelledby="listing-image-title">
                <div class="mb-5 flex items-start gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-surface-2 text-primary"><flux:icon.photo class="size-5" /></span>
                    <div>
                        <h2 id="listing-image-title" class="text-base font-extrabold tracking-tight">{{ __('Add a product image') }}</h2>
                        <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('A clear image helps customers recognise what they are buying.') }}</p>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-[10rem_minmax(0,1fr)]">
                    <div class="aspect-square overflow-hidden rounded-2xl border border-line bg-surface-2">
                        @if ($image)
                            <img src="{{ $image->temporaryUrl() }}" alt="{{ __('Preview of your new product image') }}" class="size-full object-cover">
                        @elseif ($existingImageUrl && ! $removeImage)
                            <img src="{{ $existingImageUrl }}" alt="{{ $imageAlt ?: $title }}" class="size-full object-cover">
                        @else
                            <div class="grid size-full place-items-center text-muted">
                                <span class="grid size-12 place-items-center rounded-2xl bg-surface text-primary"><flux:icon.photo class="size-6" /></span>
                            </div>
                        @endif
                    </div>
                    <div class="space-y-3">
                        <label for="product_image" class="block cursor-pointer rounded-2xl border border-dashed border-line bg-background/60 p-4 transition hover:border-primary/50 hover:bg-primary/5">
                            <span class="flex items-start gap-3">
                                <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-primary-soft text-primary"><flux:icon.arrow-up-tray class="size-4" /></span>
                                <span>
                                    <span class="block text-xs font-extrabold text-txt">{{ $image ? __('Choose a different image') : __('Choose an image') }}</span>
                                    <span class="mt-1 block text-[11px] leading-relaxed text-muted">{{ __('JPG, PNG, or WebP. Maximum file size: 5 MB.') }}</span>
                                </span>
                            </span>
                            <input id="product_image" type="file" wire:model="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="sr-only">
                        </label>
                        <div wire:loading wire:target="image" class="text-xs font-semibold text-primary" role="status">{{ __('Uploading image…') }}</div>
                        @error('image')<p class="text-xs text-danger" role="alert">{{ $message }}</p>@enderror
                        @if ($existingImageUrl && ! $image)
                            <button type="button" wire:click="$toggle('removeImage')" class="text-xs font-bold text-danger hover:underline">
                                {{ $removeImage ? __('Keep current image') : __('Remove current image') }}
                            </button>
                        @endif
                        <div>
                            <label for="product_image_alt" class="mb-1.5 block text-xs font-bold text-txt">{{ __('Image description') }} <span class="font-normal text-muted">({{ __('optional') }})</span></label>
                            <input id="product_image_alt" type="text" wire:model="imageAlt" maxlength="120" placeholder="{{ __('Describe the image for customers using screen readers') }}" class="h-11 w-full rounded-xl border border-line bg-surface-2 px-3 text-xs text-txt outline-none transition placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20">
                            @error('imageAlt')<p class="mt-1.5 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>
            </section>

            @error('capacity')
                <p class="rounded-2xl border border-danger/20 bg-danger-soft p-4 text-xs font-semibold leading-relaxed text-danger-ink" role="alert">{{ $message }}</p>
            @enderror
            @error('attributeValues')
                <p class="rounded-2xl border border-danger/20 bg-danger-soft p-4 text-xs font-semibold leading-relaxed text-danger-ink" role="alert">{{ $message }}</p>
            @enderror

            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
                <a href="{{ route('seller.products.index') }}" wire:navigate class="inline-flex min-h-11 items-center justify-center rounded-xl border border-line bg-surface px-5 text-xs font-bold text-txt transition hover:bg-surface-2">{{ __('Cancel') }}</a>
                <button type="submit" wire:loading.attr="disabled" wire:target="save,image" @disabled(! $canSubmit || ($categoryNeedsKyc && ! $businessKycApproved)) class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-primary px-6 text-xs font-extrabold text-primary-foreground shadow-soft transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 disabled:cursor-not-allowed disabled:opacity-50">
                    <span wire:loading.remove wire:target="save,image" class="inline-flex items-center gap-2"><flux:icon.paper-airplane class="size-4" /> {{ __('Submit for review') }}</span>
                    <span wire:loading wire:target="save" class="inline-flex items-center gap-2"><span class="size-4 animate-spin rounded-full border-2 border-primary-foreground/40 border-t-primary-foreground"></span> {{ __('Submitting…') }}</span>
                </button>
            </div>
        </form>

        <aside class="space-y-4 lg:sticky lg:top-6">
            <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft">
                <span class="grid size-11 place-items-center rounded-2xl bg-primary-soft text-primary"><flux:icon.clipboard-document-check class="size-5" /></span>
                <h2 class="mt-4 text-sm font-extrabold">{{ __('What happens next?') }}</h2>
                <ol class="mt-4 space-y-3">
                    @foreach ([__('Your listing is sent to our review team.'), __('You can track it as “Under review” in Products.'), __('It appears in your store after approval.')] as $step => $message)
                        <li wire:key="review-step-{{ $step }}" class="flex items-start gap-2.5">
                            <span class="grid size-5 shrink-0 place-items-center rounded-full bg-primary/10 text-[10px] font-extrabold text-primary">{{ $step + 1 }}</span>
                            <span class="text-xs leading-relaxed text-muted">{{ $message }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>

            <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-xs font-extrabold">{{ __('Plan listing limit') }}</h2>
                    <flux:icon.chart-bar class="size-4 text-primary" />
                </div>
                <p class="mt-2 text-xs leading-relaxed text-muted">
                    @if ($listingLimit === null)
                        {{ __('Your plan includes unlimited active listings.') }}
                    @else
                        {{ __(':used of :limit active listings used', ['used' => number_format($usedListings), 'limit' => number_format($listingLimit)]) }}
                    @endif
                </p>
                @if ($listingLimit !== null && $listingLimit > 0)
                    <div class="mt-3 h-2 overflow-hidden rounded-full bg-surface-2" role="progressbar" aria-label="{{ __('Active listing limit') }}" aria-valuemin="0" aria-valuemax="{{ $listingLimit }}" aria-valuenow="{{ min($usedListings, $listingLimit) }}">
                        <div class="h-full rounded-full bg-primary transition-all" style="width: {{ min(100, (int) round(($usedListings / $listingLimit) * 100)) }}%"></div>
                    </div>
                @endif
                <p class="mt-3 text-[11px] leading-relaxed text-muted">{{ __('Active listings and listings under review use a plan slot. Drafts do not.') }}</p>
                @if (! $canSubmit)
                    <a href="{{ route('seller.plan') }}" wire:navigate class="mt-4 inline-flex min-h-9 items-center gap-2 rounded-lg bg-primary px-3 text-xs font-extrabold text-primary-foreground transition hover:bg-primary-hover">{{ __('Review your plan') }} <flux:icon.arrow-right class="size-3.5" /></a>
                @endif
            </section>

            <section class="flex items-start gap-3 rounded-2xl border border-line bg-surface-2/60 p-4">
                <span class="grid size-8 shrink-0 place-items-center rounded-xl bg-info-soft text-info-ink"><flux:icon.light-bulb class="size-4" /></span>
                <p class="text-[11px] leading-relaxed text-muted">{{ __('Tip: accurate prices, specific details, and clear delivery terms help prevent misunderstandings.') }}</p>
            </section>
        </aside>
    </div>
</div>
