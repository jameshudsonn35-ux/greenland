<div class="space-y-6">
    <header class="relative isolate overflow-hidden rounded-3xl border border-line bg-surface shadow-soft">
        <div class="pointer-events-none absolute inset-0 bg-glow" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -right-20 -top-24 size-72 rounded-full bg-primary/10 blur-3xl" aria-hidden="true"></div>

        <div class="relative flex flex-col gap-5 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-7">
            <div class="flex min-w-0 items-start gap-3.5">
                <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-primary-soft text-primary">
                    <flux:icon.building-storefront class="size-6" />
                </span>
                <div class="min-w-0">
                    <span class="inline-flex items-center gap-1.5 text-[10px] font-extrabold uppercase tracking-[0.14em] text-primary">
                        {{ __('Business settings') }}
                    </span>
                    <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-txt sm:text-3xl">{{ __('Your store profile') }}</h1>
                    <p class="mt-2 max-w-2xl text-sm leading-relaxed text-muted">{{ __('Keep your storefront details clear and up to date so customers know what to expect.') }}</p>
                </div>
            </div>

            <a href="{{ $storeUrl }}" wire:navigate class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl border border-line bg-surface px-4 text-xs font-extrabold text-txt transition hover:border-primary/40 hover:bg-primary/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                <flux:icon.eye class="size-4 text-primary" />
                {{ __('Preview storefront') }}
            </a>
        </div>
    </header>

    <form wire:submit="save" class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_19rem]">
        <div class="space-y-5">
            <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-6" aria-labelledby="store-identity-title">
                <div class="mb-5">
                    <h2 id="store-identity-title" class="text-base font-extrabold tracking-tight text-txt">{{ __('Store identity') }}</h2>
                    <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('Choose the name and public link customers will recognize.') }}</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="store_name" class="mb-2 block text-xs font-bold text-txt">{{ __('Store name') }}</label>
                        <input id="store_name" type="text" wire:model="store_name" maxlength="60" autocomplete="organization" class="w-full rounded-xl border border-line bg-surface-2 px-3.5 py-3 text-sm font-semibold text-txt outline-none transition placeholder:font-normal placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20">
                        @error('store_name')<p class="mt-1.5 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="store_slug" class="mb-2 block text-xs font-bold text-txt">{{ __('Store link') }}</label>
                        <div class="flex min-h-11 items-center rounded-xl border border-line bg-surface-2 focus-within:border-primary focus-within:ring-2 focus-within:ring-primary/20">
                            <span class="shrink-0 pl-3.5 text-xs text-muted">/store/</span>
                            <input id="store_slug" type="text" wire:model="slug" maxlength="120" autocomplete="off" class="w-full min-w-0 bg-transparent px-2 py-3 text-sm font-semibold text-txt outline-none">
                        </div>
                        @error('slug')
                            <p class="mt-1.5 text-xs text-danger" role="alert">{{ $message }}</p>
                        @else
                            <p class="mt-1.5 text-[11px] text-muted">{{ __('Use lowercase letters, numbers, and dashes.') }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="store_tagline" class="mb-2 block text-xs font-bold text-txt">{{ __('Tagline') }} <span class="font-normal text-muted">({{ __('optional') }})</span></label>
                        <input id="store_tagline" type="text" wire:model="tagline" maxlength="90" class="w-full rounded-xl border border-line bg-surface-2 px-3.5 py-3 text-sm font-semibold text-txt outline-none transition placeholder:font-normal placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20" placeholder="{{ __('One line that tells customers what you do') }}">
                        @error('tagline')<p class="mt-1.5 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="country_code" class="mb-2 block text-xs font-bold text-txt">{{ __('Country') }} <span class="font-normal text-muted">({{ __('optional') }})</span></label>
                        <select id="country_code" wire:model="country_code" class="w-full rounded-xl border border-line bg-surface-2 px-3.5 py-3 text-sm font-semibold text-txt outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20">
                            <option value="">{{ __('Select country') }}</option>
                            @foreach ($countries as $country)
                                <option value="{{ $country->iso2 }}">{{ $country->name }}</option>
                            @endforeach
                        </select>
                        @error('country_code')<p class="mt-1.5 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="support_hours" class="mb-2 block text-xs font-bold text-txt">{{ __('Support hours') }} <span class="font-normal text-muted">({{ __('optional') }})</span></label>
                        <input id="support_hours" type="text" wire:model="support_hours" maxlength="80" class="w-full rounded-xl border border-line bg-surface-2 px-3.5 py-3 text-sm font-semibold text-txt outline-none transition placeholder:font-normal placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20" placeholder="{{ __('e.g. Mon–Sat, 9am–5pm') }}">
                        @error('support_hours')<p class="mt-1.5 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>

            <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-6" aria-labelledby="store-details-title">
                <div class="mb-5">
                    <h2 id="store-details-title" class="text-base font-extrabold tracking-tight text-txt">{{ __('Tell customers about your store') }}</h2>
                    <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('Share useful information that helps set expectations before a customer places an order.') }}</p>
                </div>

                <div class="space-y-4">
                    <div>
                        <label for="store_bio" class="mb-2 block text-xs font-bold text-txt">{{ __('About your store') }} <span class="font-normal text-muted">({{ __('optional') }})</span></label>
                        <textarea id="store_bio" wire:model="bio" rows="5" maxlength="600" class="w-full resize-y rounded-xl border border-line bg-surface-2 px-3.5 py-3 text-sm leading-relaxed text-txt outline-none transition placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20" placeholder="{{ __('What you sell and what customers can expect from you.') }}"></textarea>
                        @error('bio')<p class="mt-1.5 text-xs text-danger" role="alert">{{ $message }}</p>@else<p class="mt-1.5 text-[11px] text-muted">{{ __('Keep it clear and focused on your business.') }}</p>@enderror
                    </div>

                    <div>
                        <label for="store_announcement" class="mb-2 block text-xs font-bold text-txt">{{ __('Store announcement') }} <span class="font-normal text-muted">({{ __('optional') }})</span></label>
                        <input id="store_announcement" type="text" wire:model="announcement" maxlength="200" class="w-full rounded-xl border border-line bg-surface-2 px-3.5 py-3 text-sm font-semibold text-txt outline-none transition placeholder:font-normal placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20" placeholder="{{ __('A short update customers should know') }}">
                        @error('announcement')<p class="mt-1.5 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="store_policies" class="mb-2 block text-xs font-bold text-txt">{{ __('Delivery and support policy') }} <span class="font-normal text-muted">({{ __('optional') }})</span></label>
                        <textarea id="store_policies" wire:model="policies" rows="4" maxlength="1000" class="w-full resize-y rounded-xl border border-line bg-surface-2 px-3.5 py-3 text-sm leading-relaxed text-txt outline-none transition placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20" placeholder="{{ __('Explain how you deliver and support customers after a sale.') }}"></textarea>
                        @error('policies')<p class="mt-1.5 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="mt-5 flex flex-col-reverse gap-3 border-t border-line pt-5 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-[11px] leading-relaxed text-muted">{{ __('Your changes appear on your storefront after you save.') }}</p>
                    <button type="submit" class="inline-flex min-h-11 w-full shrink-0 items-center justify-center gap-2 rounded-xl bg-primary px-5 text-sm font-extrabold text-primary-foreground shadow-sm transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 disabled:cursor-wait disabled:opacity-60 sm:w-auto" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading.remove wire:target="save" class="inline-flex items-center gap-2"><flux:icon.check class="size-4" /> {{ __('Save changes') }}</span>
                        <span wire:loading wire:target="save" class="inline-flex items-center gap-2"><span class="size-4 animate-spin rounded-full border-2 border-primary-foreground/40 border-t-primary-foreground"></span> {{ __('Saving…') }}</span>
                    </button>
                </div>
            </section>
        </div>

        <aside class="space-y-4 xl:sticky xl:top-24">
            <section class="rounded-2xl border border-line bg-surface p-4 shadow-soft">
                <div class="flex items-center justify-between gap-3">
                    <span class="grid size-10 place-items-center rounded-xl bg-primary-soft text-primary">
                        <flux:icon.building-storefront class="size-5" />
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-surface-2 px-2.5 py-1 text-[10px] font-bold text-muted">
                        <span class="size-1.5 rounded-full {{ $profile->status === 'active' ? 'bg-success' : 'bg-warning' }}" aria-hidden="true"></span>
                        {{ __(ucfirst(str_replace('_', ' ', $profile->status))) }}
                    </span>
                </div>
                <h2 class="mt-3 truncate text-sm font-extrabold text-txt">{{ $store_name }}</h2>
                <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('Your profile is the first impression customers get of your business.') }}</p>
            </section>

            <section class="rounded-2xl border border-primary/20 bg-primary-soft/40 p-4">
                <span class="grid size-9 place-items-center rounded-xl bg-primary/10 text-primary">
                    <flux:icon.light-bulb class="size-4" />
                </span>
                <h2 class="mt-3 text-sm font-extrabold text-txt">{{ __('A helpful profile builds trust') }}</h2>
                <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('Use a clear store name, explain what you offer, and keep your delivery and support information current.') }}</p>
            </section>
        </aside>
    </form>
</div>
