@php($copy = config('websites.request'))

<div class="space-y-6">
    <a href="{{ route('websites.index') }}" wire:navigate class="inline-flex items-center gap-1.5 text-xs font-bold text-muted transition hover:text-primary">
        <flux:icon.arrow-left class="size-4" /> {{ __($copy['back_link']) }}
    </a>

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

        <div class="relative grid items-center gap-7 lg:grid-cols-[minmax(0,1fr)_18rem]">
            <div class="max-w-3xl">
                <p class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-wide text-white">
                    <flux:icon.globe-alt class="size-3.5" />
                    {{ __($copy['hero']['eyebrow']) }}
                </p>
                <h1 class="mt-4 text-3xl font-extrabold leading-tight tracking-tight text-white sm:text-4xl">
                    {{ __($copy['hero']['title']) }}
                </h1>
                <p class="mt-3 max-w-2xl text-sm leading-relaxed text-white/80 sm:text-base">
                    {{ __($copy['hero']['description']) }}
                </p>
                <a href="{{ route('websites.projects') }}" wire:navigate class="mt-5 inline-flex min-h-10 items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 text-xs font-bold text-white transition hover:bg-white/20">
                    <flux:icon.rectangle-stack class="size-4" /> {{ __($copy['hero']['track_projects']) }}
                </a>
            </div>

            <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-sm sm:p-5 mt-3">
                <p class="mb-4 text-[10px] font-extrabold uppercase tracking-[0.16em] text-white/65">{{ __($copy['steps']['heading']) }}</p>
                <ol class="space-y-3">
                    @foreach ($copy['steps']['items'] as $step)
                        <li wire:key="website-request-step-{{ $loop->index }}" class="flex items-center gap-3 text-xs font-bold text-white">
                            <span class="grid size-7 shrink-0 place-items-center rounded-full border border-white/20 bg-white/10 text-[11px] font-extrabold">{{ $loop->iteration }}</span>
                            <span>{{ __($step) }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </header>

    <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_19rem]">
        <form wire:submit="submit" class="min-w-0 space-y-6 rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-7 lg:p-8">
            <div class="flex items-start gap-3 border-b border-line pb-5">
                <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-primary-soft text-primary">
                    <flux:icon.clipboard-document-list class="size-5" />
                </span>
                <div>
                    <h2 class="text-base font-extrabold">{{ __($copy['form']['title']) }}</h2>
                    <p class="mt-1 text-xs leading-relaxed text-muted">{{ __($copy['form']['intro']) }}</p>
                </div>
            </div>

            <section class="space-y-4" aria-labelledby="website-request-basics">
                <h3 id="website-request-basics" class="text-xs font-extrabold uppercase tracking-wider text-muted">{{ __($copy['form']['basics_heading']) }}</h3>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block space-y-1.5 text-xs font-bold">
                        <span>{{ __($copy['form']['project_name']['label']) }} <span class="text-danger">*</span></span>
                        <input wire:model="name" type="text" maxlength="160" required class="w-full rounded-xl border border-line bg-surface-2 px-3.5 py-3 text-sm font-semibold text-txt outline-none transition placeholder:font-normal placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20" placeholder="{{ __($copy['form']['project_name']['placeholder']) }}">
                        @error('name') <span class="block font-medium text-danger">{{ $message }}</span> @enderror
                    </label>
                    <label class="block space-y-1.5 text-xs font-bold">
                        <span>{{ __($copy['form']['business_name']['label']) }}</span>
                        <input wire:model="businessName" type="text" maxlength="120" class="w-full rounded-xl border border-line bg-surface-2 px-3.5 py-3 text-sm font-semibold text-txt outline-none transition placeholder:font-normal placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20" placeholder="{{ __($copy['form']['business_name']['placeholder']) }}">
                        @error('businessName') <span class="block font-medium text-danger">{{ $message }}</span> @enderror
                    </label>
                    <label class="block space-y-1.5 text-xs font-bold">
                        <span>{{ __($copy['form']['website_type']['label']) }}</span>
                        <select wire:model="websiteType" class="w-full rounded-xl border border-line bg-surface-2 px-3.5 py-3 text-sm font-semibold text-txt outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20">
                            @foreach ($copy['form']['website_type']['options'] as $value => $label)
                                <option value="{{ $value }}">{{ __($label) }}</option>
                            @endforeach
                        </select>
                        @error('websiteType') <span class="block font-medium text-danger">{{ $message }}</span> @enderror
                    </label>
                    <label class="block space-y-1.5 text-xs font-bold">
                        <span>{{ __($copy['form']['expected_pages']) }}</span>
                        <input wire:model="expectedPages" type="number" min="1" max="100" class="w-full rounded-xl border border-line bg-surface-2 px-3.5 py-3 text-sm font-semibold text-txt outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20">
                        @error('expectedPages') <span class="block font-medium text-danger">{{ $message }}</span> @enderror
                    </label>
                </div>
            </section>

            <label class="block space-y-1.5 text-xs font-bold">
                <span>{{ __($copy['form']['description']['label']) }} <span class="text-danger">*</span></span>
                <span class="block text-[11px] font-medium leading-relaxed text-muted">{{ __($copy['form']['description']['hint']) }}</span>
                <textarea wire:model="description" rows="5" minlength="30" maxlength="10000" required class="w-full resize-y rounded-xl border border-line bg-surface-2 px-3.5 py-3 text-sm leading-relaxed text-txt outline-none transition placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20" placeholder="{{ __($copy['form']['description']['placeholder']) }}"></textarea>
                @error('description') <span class="block font-medium text-danger">{{ $message }}</span> @enderror
            </label>

            <section class="space-y-4 border-t border-line pt-5" aria-labelledby="website-request-style">
                <h3 id="website-request-style" class="text-xs font-extrabold uppercase tracking-wider text-muted">{{ __($copy['form']['references_heading']) }}</h3>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block space-y-1.5 text-xs font-bold">
                        <span>{{ __($copy['form']['reference_urls']['label']) }}</span>
                        <textarea wire:model="referenceUrls" rows="3" maxlength="2000" class="w-full resize-y rounded-xl border border-line bg-surface-2 px-3.5 py-3 text-sm leading-relaxed text-txt outline-none transition placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20" placeholder="{{ __($copy['form']['reference_urls']['placeholder']) }}"></textarea>
                        <span class="block text-[11px] font-medium leading-relaxed text-muted">{{ __($copy['form']['reference_urls']['hint']) }}</span>
                        @error('referenceUrls') <span class="block font-medium text-danger">{{ $message }}</span> @enderror
                        @error('urls.*') <span class="block font-medium text-danger">{{ $message }}</span> @enderror
                    </label>
                    <div class="space-y-4">
                        <label class="block space-y-1.5 text-xs font-bold">
                            <span>{{ __($copy['form']['preferred_colors']['label']) }}</span>
                            <input wire:model="preferredColors" type="text" maxlength="120" class="w-full rounded-xl border border-line bg-surface-2 px-3.5 py-3 text-sm font-semibold text-txt outline-none transition placeholder:font-normal placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20" placeholder="{{ __($copy['form']['preferred_colors']['placeholder']) }}">
                            @error('preferredColors') <span class="block font-medium text-danger">{{ $message }}</span> @enderror
                        </label>
                        <label class="block space-y-1.5 text-xs font-bold">
                            <span>{{ __($copy['form']['preferred_delivery_date']) }}</span>
                            <input wire:model="preferredDeliveryDate" type="date" min="{{ now()->toDateString() }}" class="w-full rounded-xl border border-line bg-surface-2 px-3.5 py-3 text-sm font-semibold text-txt outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20">
                            @error('preferredDeliveryDate') <span class="block font-medium text-danger">{{ $message }}</span> @enderror
                        </label>
                    </div>
                </div>
            </section>

            <fieldset class="space-y-4 rounded-2xl border border-line bg-surface-2/50 p-4 sm:p-5">
                <legend class="px-1 text-xs font-extrabold">{{ __($copy['form']['budget']['heading']) }} <span class="font-medium text-muted">({{ __($copy['form']['budget']['optional']) }})</span></legend>
                <p class="-mt-1 text-[11px] leading-relaxed text-muted">{{ __($copy['form']['budget']['description']) }}</p>
                <div class="grid gap-4 sm:grid-cols-3">
                    <label class="block space-y-1.5 text-xs font-bold">
                        <span>{{ __($copy['form']['budget']['currency']) }}</span>
                        <select wire:model="currencyCode" class="w-full rounded-xl border border-line bg-surface px-3.5 py-3 text-sm font-semibold text-txt outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20">
                            @foreach ($currencies as $currency)
                                <option value="{{ $currency->code }}">{{ $currency->code }} — {{ $currency->name }}</option>
                            @endforeach
                        </select>
                        @error('currencyCode') <span class="block font-medium text-danger">{{ $message }}</span> @enderror
                    </label>
                    <label class="block space-y-1.5 text-xs font-bold">
                        <span>{{ __($copy['form']['budget']['minimum']) }}</span>
                        <input wire:model="budgetMin" type="number" min="0" max="99999999" step="any" class="w-full rounded-xl border border-line bg-surface px-3.5 py-3 text-sm font-semibold text-txt outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20" placeholder="0">
                        @error('budgetMin') <span class="block font-medium text-danger">{{ $message }}</span> @enderror
                    </label>
                    <label class="block space-y-1.5 text-xs font-bold">
                        <span>{{ __($copy['form']['budget']['maximum']) }}</span>
                        <input wire:model="budgetMax" type="number" min="0" max="99999999" step="any" class="w-full rounded-xl border border-line bg-surface px-3.5 py-3 text-sm font-semibold text-txt outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20" placeholder="0">
                        @error('budgetMax') <span class="block font-medium text-danger">{{ $message }}</span> @enderror
                    </label>
                </div>
            </fieldset>

            <label class="block space-y-1.5 text-xs font-bold">
                <span>{{ __($copy['form']['customer_notes']['label']) }}</span>
                <textarea wire:model="customerNotes" rows="3" maxlength="5000" class="w-full resize-y rounded-xl border border-line bg-surface-2 px-3.5 py-3 text-sm leading-relaxed text-txt outline-none transition placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20" placeholder="{{ __($copy['form']['customer_notes']['placeholder']) }}"></textarea>
                @error('customerNotes') <span class="block font-medium text-danger">{{ $message }}</span> @enderror
            </label>

            @error('request')
                <p class="rounded-xl border border-danger/25 bg-danger/10 p-3 text-xs font-semibold text-danger" role="alert">{{ $message }}</p>
            @enderror

            <div class="flex flex-col-reverse gap-4 border-t border-line pt-5 sm:flex-row sm:items-center sm:justify-between">
                <p class="flex items-start gap-2 text-[11px] leading-relaxed text-muted">
                    <flux:icon.lock-closed class="mt-0.5 size-4 shrink-0 text-success" />
                    {{ __($copy['form']['no_payment_notice']) }}
                </p>
                <button type="submit" wire:loading.attr="disabled" wire:target="submit" class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-primary px-5 text-sm font-extrabold text-primary-foreground shadow-sm transition hover:bg-primary-hover focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary disabled:cursor-wait disabled:opacity-60">
                    <span wire:loading.remove wire:target="submit">{{ __($copy['form']['submit']) }}</span>
                    <span wire:loading wire:target="submit">{{ __($copy['form']['submitting']) }}</span>
                    <flux:icon.arrow-right class="size-4" />
                </button>
            </div>
        </form>

        <aside class="space-y-4 xl:sticky xl:top-24">
            <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-6">
                <h2 class="mt-2 text-sm font-extrabold">{{ __($copy['sidebar']['quote']['title']) }}</h2>
                <p class="mt-2 text-xs leading-relaxed text-muted">{{ __($copy['sidebar']['quote']['description']) }}</p>
                <div class="mt-4 space-y-3 border-t border-line pt-4">
                    <div class="flex items-start gap-2.5 text-xs">
                        <flux:icon.check-circle class="mt-0.5 size-4 shrink-0 text-success" />
                        <span>{{ __($copy['sidebar']['quote']['wallet']) }}</span>
                    </div>
                    <div class="flex items-start gap-2.5 text-xs">
                        <flux:icon.check-circle class="mt-0.5 size-4 shrink-0 text-success" />
                        <span>{{ __($copy['sidebar']['quote']['progress']) }}</span>
                    </div>
                    <div class="flex items-start gap-2.5 text-xs">
                        <flux:icon.lock-closed class="mt-0.5 size-4 shrink-0 text-primary" />
                        <span>{{ __($copy['sidebar']['quote']['privacy']) }}</span>
                    </div>
                </div>
            </section>

            <section class="rounded-3xl border border-primary/15 bg-primary-soft/60 p-5 sm:p-6">
                <h2 class="text-xs font-extrabold text-primary-ink">{{ __($copy['sidebar']['inspiration']['title']) }}</h2>
                <p class="mt-1.5 text-xs leading-relaxed text-primary-ink/80">{{ __($copy['sidebar']['inspiration']['description']) }}</p>
                <a href="{{ route('websites.index') }}" wire:navigate class="mt-4 inline-flex min-h-10 items-center gap-2 rounded-xl bg-primary px-3.5 text-xs font-extrabold text-primary-foreground transition hover:bg-primary-hover">
                    <flux:icon.squares-2x2 class="size-4" /> {{ __($copy['sidebar']['inspiration']['button']) }}
                </a>
            </section>
        </aside>
    </div>
</div>
