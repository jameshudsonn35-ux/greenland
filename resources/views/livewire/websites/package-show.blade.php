<div class="space-y-6">
    <a href="{{ route('websites.index') }}" wire:navigate class="inline-flex items-center gap-1.5 text-xs font-bold text-muted hover:text-primary">
        <flux:icon.arrow-left class="size-4" /> {{ __('All websites') }}
    </a>

    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
        <div>
            <span class="chip bg-primary-soft text-primary"><flux:icon.globe-alt class="size-3" /> {{ $package->category->name }}</span>
            <h1 class="mt-2 text-2xl font-extrabold tracking-tight sm:text-3xl">{{ $package->name }}</h1>
            <p class="mt-1 max-w-3xl text-sm text-muted">{{ $package->short_description }}</p>
        </div> 
    </div>

    <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_22rem]">
        <div class="space-y-5">
            <section class="card overflow-hidden">
                @if ($galleryImages->isNotEmpty())
                    <div class="aspect-[16/9] overflow-hidden bg-surface-2">
                        <img src="{{ $galleryImages->first() }}" alt="{{ $package->display['alt'] ?: $package->name }}" class="size-full object-cover" decoding="async">
                    </div>
                @else
                    <div class="grid aspect-[16/9] place-items-center bg-linear-to-br from-brand-soft via-surface-2 to-primary/10">
                        <span class="grid size-20 place-items-center rounded-3xl bg-surface/80 text-primary shadow-soft"><flux:icon.globe-alt class="size-10" /></span>
                    </div>
                @endif
                @if ($galleryImages->count() > 1)
                    <div class="no-scrollbar flex gap-2 overflow-x-auto p-3">
                        @foreach ($galleryImages->skip(1) as $image)
                            <img wire:key="website-gallery-{{ $loop->index }}" src="{{ $image }}" alt="" class="aspect-[4/3] w-28 shrink-0 rounded-xl border border-line object-cover" loading="lazy">
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="card space-y-3 p-5 sm:p-6">
                <h2 class="text-base font-extrabold">{{ __('About this website') }}</h2>
                <div class="whitespace-pre-line text-sm leading-relaxed text-muted">{{ $package->description }}</div>
                <div class="flex flex-wrap gap-2 pt-1">
                    @if ($demoUrl)
                        <a href="{{ $demoUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-ghost"><flux:icon.arrow-top-right-on-square class="size-4" /> {{ __('Live preview') }}</a>
                    @endif
                    @if ($videoUrl)
                        <a href="{{ $videoUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-ghost"><flux:icon.play class="size-4" /> {{ __('Watch walkthrough') }}</a>
                    @endif
                </div>
            </section>

            <div class="grid gap-5 md:grid-cols-2">
                <section class="card p-5">
                    <h2 class="mb-3 text-sm font-extrabold">{{ __('What is included') }}</h2>
                    <div class="space-y-2.5">
                        @foreach ([
                            'responsive' => __('Responsive design'),
                            'admin_dashboard' => __('Admin dashboard'),
                            'source_code_included' => __('Source code'),
                            'documentation_included' => __('Documentation'),
                            'installation_included' => __('Installation'),
                            'hosting_included' => __('Hosting'),
                            'domain_included' => __('Domain'),
                        ] as $field => $label)
                            <div wire:key="website-inclusion-{{ $field }}" class="flex items-center gap-2.5 text-xs">
                                @if ($package->{$field})
                                    <flux:icon.check-circle class="size-4 shrink-0 text-success" />
                                    <span>{{ $label }}</span>
                                @else
                                    <flux:icon.minus-circle class="size-4 shrink-0 text-muted/60" />
                                    <span class="text-muted">{{ $label }}</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </section>

                <section class="card p-5">
                    <h2 class="mb-3 text-sm font-extrabold">{{ __('Package details') }}</h2>
                    <dl class="space-y-2.5 text-xs">
                        <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Website type') }}</dt><dd class="text-right font-semibold">{{ str($package->website_type)->replace('_', ' ')->title() }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('License') }}</dt><dd class="text-right font-semibold">{{ $package->license_type->label() }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Delivery estimate') }}</dt><dd class="text-right font-semibold">{{ trans_choice(':count day|:count days', $package->delivery_days, ['count' => $package->delivery_days]) }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Revisions') }}</dt><dd class="text-right font-semibold">{{ $package->revision_limit }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Support') }}</dt><dd class="text-right font-semibold">{{ trans_choice(':count day|:count days', $package->support_days, ['count' => $package->support_days]) }}</dd></div>
                        @if ($package->database_type)
                            <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Database') }}</dt><dd class="text-right font-semibold">{{ $package->database_type }}</dd></div>
                        @endif
                    </dl>
                </section>
            </div>

            @foreach ([
                'technology_stack' => __('Technology'),
                'pages' => __('Included pages'),
                'features' => __('Features'),
                'deliverables' => __('Deliverables'),
                'requirements' => __('What we need from you'),
            ] as $field => $heading)
                @if ($package->{$field})
                    <section class="card p-5 sm:p-6">
                        <h2 class="mb-3 text-sm font-extrabold">{{ $heading }}</h2>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($package->{$field} as $item)
                                <span wire:key="website-{{ $field }}-{{ $loop->index }}" class="inline-flex items-center gap-1.5 rounded-xl border border-line bg-surface-2/60 px-3 py-2 text-xs font-semibold">
                                    @if ($field === 'technology_stack')<flux:icon.code-bracket class="size-3.5 text-primary" />@else<flux:icon.check class="size-3.5 text-success" />@endif
                                    {{ $item }}
                                </span>
                            @endforeach
                        </div>
                    </section>
                @endif
            @endforeach

            @if ($package->license_notes)
                <section class="card p-5">
                    <h2 class="mb-2 text-sm font-extrabold">{{ __('License notes') }}</h2>
                    <p class="whitespace-pre-line text-xs leading-relaxed text-muted">{{ $package->license_notes }}</p>
                </section>
            @endif
        </div>

        <aside class="space-y-4 xl:sticky xl:top-24">
            <section class="card p-5 sm:p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-muted">{{ __('Package price') }}</p>
                        <p class="mt-1 text-3xl font-extrabold tabular-nums">{{ $package->formattedPrice() }}</p>
                    </div>
                    @if ($package->is_featured)
                        <span class="chip bg-primary-soft text-primary"><flux:icon.sparkles class="size-3" /> {{ __('Featured') }}</span>
                    @endif
                </div>

                <div class="my-5 space-y-2.5 border-y border-line py-4 text-xs">
                    <div class="flex items-center justify-between gap-3"><span class="inline-flex items-center gap-2 text-muted"><flux:icon.clock class="size-4" /> {{ __('Estimated delivery') }}</span><span class="font-bold">{{ trans_choice(':count day|:count days', $package->delivery_days, ['count' => $package->delivery_days]) }}</span></div>
                    <div class="flex items-center justify-between gap-3"><span class="inline-flex items-center gap-2 text-muted"><flux:icon.shield-check class="size-4" /> {{ __('License') }}</span><span class="font-bold">{{ $package->license_type->label() }}</span></div>
                </div>

                @error('purchase')
                    <p class="mb-3 rounded-xl border border-danger/30 bg-danger/10 p-3 text-xs text-danger" role="alert">{{ $message }}</p>
                @enderror

                <button type="button" wire:click="purchase" wire:loading.attr="disabled" wire:target="purchase" class="btn btn-primary w-full">
                    <span wire:loading.remove wire:target="purchase"><flux:icon.wallet class="size-4" /> {{ __('Buy with wallet') }}</span>
                    <span wire:loading wire:target="purchase">{{ __('Processing…') }}</span>
                </button>
                <p class="mt-3 flex items-start gap-2 text-[11px] leading-relaxed text-muted">
                    <flux:icon.lock-closed class="mt-0.5 size-4 shrink-0 text-success" />
                    {{ __('Payment is held securely against your project. Your purchase and project reference will appear in My projects.') }}
                </p>
                <a href="{{ route('websites.projects') }}" wire:navigate class="mt-4 flex items-center justify-center gap-1.5 text-xs font-bold text-primary hover:underline">
                    {{ __('View my projects') }} <flux:icon.arrow-right class="size-3.5" />
                </a>
            </section>

            <section class="rounded-2xl border border-primary/20 bg-primary-soft/50 p-4">
                <h2 class="flex items-center gap-2 text-xs font-extrabold"><flux:icon.information-circle class="size-4 text-primary" />{{ __('Before you buy') }}</h2>
                <p class="mt-1.5 text-[11px] leading-relaxed text-muted">{{ __('Check the license type, requirements, delivery estimate, and included services. Only the items listed in this package are included.') }}</p>
            </section>
        </aside>
    </div>
</div>
