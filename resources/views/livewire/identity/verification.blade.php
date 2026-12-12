<div class="mx-auto max-w-6xl space-y-6 py-6">
    <header class="relative isolate overflow-hidden rounded-[2rem] bg-gradient-to-br from-primary-deep via-primary to-primary-hover p-6 text-white shadow-soft sm:p-8 lg:p-10">
        <div class="pointer-events-none absolute -right-20 -top-24 size-72 rounded-full bg-white/10 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-36 left-1/3 size-80 rounded-full bg-black/10 blur-3xl" aria-hidden="true"></div>

        <div class="relative grid gap-6 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end">
            <div class="max-w-3xl">
                <a href="{{ route('profile.edit') }}" wire:navigate class="inline-flex items-center gap-2 text-xs font-bold text-white/75 transition hover:text-white">
                    <flux:icon.arrow-left class="size-3.5" />
                    {{ __('Account settings') }}
                </a>
                <p class="mt-6 inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-[0.12em] text-white/90">
                    <flux:icon.shield-check class="size-4" />
                    {{ $scopeLabel }}
                </p>
                <h1 class="mt-4 text-balance text-3xl font-extrabold tracking-tight sm:text-4xl">
                    {{ $scope === 'business' ? __('Verify your business account') : __('Verify your identity') }}
                </h1>
                <p class="mt-3 max-w-2xl text-sm leading-6 text-white/80 sm:text-base">
                    {{ $scope === 'business'
                        ? __('Complete the verification for your seller account. This is separate from your personal verification.')
                        : __('Confirm your identity to help keep your account and the Greenland marketplace safer.') }}
                </p>
            </div>

            <div class="rounded-2xl border border-white/20 bg-white/10 p-4 backdrop-blur-sm lg:min-w-48">
                <p class="text-[11px] font-bold uppercase tracking-wide text-white/70">{{ __('Current status') }}</p>
                <p class="mt-2 text-lg font-extrabold">{{ $statusCopy['title'] }}</p>
                <p class="mt-1 text-xs text-white/75">{{ $case?->updated_at?->format('M j, Y') ?? __('No submission yet') }}</p>
            </div>
        </div>
    </header>

    @if ($canAccessBusinessVerification)
        <nav class="flex flex-wrap gap-2" aria-label="{{ __('Verification scope') }}">
            <a href="{{ route('settings.identity', ['scope' => 'personal']) }}" wire:navigate
               @class([
                    'inline-flex min-h-9 items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-extrabold transition',
                    'bg-primary text-primary-foreground shadow-sm' => $scope === 'personal',
                    'border border-line bg-surface text-muted hover:border-primary/40 hover:text-txt' => $scope !== 'personal',
               ])>
                <flux:icon.user class="size-4" />
                {{ __('Personal') }}
            </a>
            <a href="{{ route('merchant.kyc') }}" wire:navigate
               @class([
                    'inline-flex min-h-9 items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-extrabold transition',
                    'bg-primary text-primary-foreground shadow-sm' => $scope === 'business',
                    'border border-line bg-surface text-muted hover:border-primary/40 hover:text-txt' => $scope !== 'business',
               ])>
                <flux:icon.building-storefront class="size-4" />
                {{ __('Business') }}
            </a>
        </nav>
    @endif

    @if (session('success'))
        <p class="rounded-2xl border border-success/20 bg-success/10 px-4 py-3 text-sm font-semibold text-success" role="status">
            {{ session('success') }}
        </p>
    @endif

    <section class="grid gap-5 lg:grid-cols-[minmax(0,1.45fr)_minmax(18rem,.75fr)]">
        <article class="rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-7">
            <div class="flex items-start gap-4">
                <span @class([
                    'grid size-12 shrink-0 place-items-center rounded-2xl',
                    'bg-success/10 text-success' => $status === 'approved',
                    'bg-primary-soft text-primary' => $status !== 'approved',
                ])>
                    @if ($status === 'approved')
                        <flux:icon.shield-check class="size-6" />
                    @else
                        <flux:icon.identification class="size-6" />
                    @endif
                </span>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-lg font-extrabold tracking-tight text-txt">{{ $statusCopy['title'] }}</h2>
                        <span class="rounded-full px-2.5 py-1 text-[10px] font-extrabold {{ $statusCopy['tone'] }}">
                            {{ $statusCopy['title'] }}
                        </span>
                    </div>
                    <p class="mt-2 text-sm leading-6 text-muted">{{ $statusCopy['description'] }}</p>
                    @if ($case?->expires_at && $status === 'approved')
                        <p class="mt-3 text-xs font-semibold text-muted">
                            {{ __('Valid until :date', ['date' => $case->expires_at->format('M j, Y')]) }}
                        </p>
                    @endif
                </div>
            </div>

            @if ($errors->has('uploads'))
                <p class="mt-5 rounded-xl border border-danger/20 bg-danger/10 p-3 text-sm text-danger" role="alert">
                    {{ $errors->first('uploads') }}
                </p>
            @endif

            @if ($canSubmit)
                <form wire:submit="submit" class="mt-6 space-y-5">
                    <div>
                        <h3 class="text-sm font-extrabold text-txt">{{ __('Documents to submit') }}</h3>
                        <p class="mt-1 text-xs leading-5 text-muted">{{ __('Upload each requested item. Your files are stored privately and are only used for verification.') }}</p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach ($requirements as $requirement)
                            <label wire:key="kyc-upload-{{ $requirement['key'] }}" for="kyc-upload-{{ $requirement['key'] }}"
                                   class="group flex min-h-48 cursor-pointer flex-col rounded-2xl border border-line bg-surface-2/60 p-4 transition hover:border-primary/40 hover:bg-primary/5 focus-within:border-primary/50 focus-within:ring-2 focus-within:ring-primary/15">
                                <span class="flex items-start justify-between gap-3">
                                    <span class="grid size-9 place-items-center rounded-xl bg-primary-soft text-primary">
                                        @if ($requirement['key'] === 'selfie')
                                            <flux:icon.camera class="size-4" />
                                        @else
                                            <flux:icon.document-text class="size-4" />
                                        @endif
                                    </span>
                                    <span class="rounded-full border border-line bg-surface px-2 py-1 text-[10px] font-bold text-muted">{{ __('Required') }}</span>
                                </span>
                                <span class="mt-4 text-sm font-extrabold text-txt">{{ __($requirement['label']) }}</span>
                                <span class="mt-1 text-xs leading-5 text-muted">{{ __($requirement['description']) }}</span>
                                <input id="kyc-upload-{{ $requirement['key'] }}" type="file"
                                       wire:model="uploads.{{ $requirement['key'] }}"
                                       accept="{{ $requirement['accept'] }}"
                                       class="mt-4 block w-full cursor-pointer text-xs text-muted file:mr-3 file:rounded-lg file:border-0 file:bg-primary-soft file:px-3 file:py-2 file:text-xs file:font-bold file:text-primary hover:file:bg-primary/15">
                                @if (! empty($uploads[$requirement['key']]))
                                    <span class="mt-2 truncate text-xs font-semibold text-primary">{{ $uploads[$requirement['key']]->getClientOriginalName() }}</span>
                                @endif
                                <span wire:loading wire:target="uploads.{{ $requirement['key'] }}" class="mt-2 text-xs font-semibold text-primary">
                                    {{ __('Uploading file…') }}
                                </span>
                                @error('uploads.'.$requirement['key'])
                                    <span class="mt-2 text-xs font-semibold text-danger" role="alert">{{ $message }}</span>
                                @enderror
                            </label>
                        @endforeach
                    </div>

                    <div class="flex flex-col gap-3 border-t border-line pt-5 sm:flex-row sm:items-center sm:justify-between">
                        <p class="max-w-md text-xs leading-5 text-muted">{{ __('Maximum file size: 10 MB per item. Do not upload documents belonging to someone else.') }}</p>
                        <button type="submit" wire:loading.attr="disabled" wire:target="submit"
                                class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-primary px-5 py-3 text-sm font-extrabold text-primary-foreground shadow-sm transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 disabled:cursor-wait disabled:opacity-60">
                            <span wire:loading.remove wire:target="submit">{{ $case ? __('Submit new documents') : __('Submit for verification') }}</span>
                            <span wire:loading wire:target="submit" class="inline-flex items-center gap-2">
                                <span class="size-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                                {{ __('Submitting…') }}
                            </span>
                            <flux:icon.arrow-right class="size-4" />
                        </button>
                    </div>
                </form>
            @elseif ($unavailableMessage !== '')
                <div class="mt-6 rounded-2xl border border-warning/25 bg-warning/10 p-4 text-sm leading-6 text-warning" role="status">
                    {{ $unavailableMessage }}
                </div>
            @endif
        </article>

        <aside class="space-y-5">
            <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-6">
                <div class="flex items-center gap-3">
                    <span class="grid size-10 place-items-center rounded-xl bg-primary-soft text-primary">
                        <flux:icon.lock-closed class="size-5" />
                    </span>
                    <h2 class="text-sm font-extrabold text-txt">{{ __('Your privacy matters') }}</h2>
                </div>
                <p class="mt-3 text-xs leading-6 text-muted">
                    {{ __('Identity documents are kept in private storage and are not displayed publicly. We use them only to review this verification request.') }}
                </p>
            </section>

            <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-6">
                <h2 class="text-sm font-extrabold text-txt">{{ __('What happens next') }}</h2>
                <ol class="mt-4 space-y-4">
                    @foreach ([
                        __('Upload the documents requested for this account.'),
                        __('Our review team checks the submission. You do not need to resubmit while it is in review.'),
                        __('Return here to see the status and any next steps.'),
                    ] as $index => $step)
                        <li wire:key="verification-step-{{ $index }}" class="flex gap-3">
                            <span class="grid size-6 shrink-0 place-items-center rounded-full bg-primary-soft text-[11px] font-extrabold text-primary">{{ $index + 1 }}</span>
                            <span class="pt-0.5 text-xs leading-5 text-muted">{{ $step }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>
        </aside>
    </section>

    <section class="space-y-3">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="text-lg font-extrabold tracking-tight text-txt">{{ __('Verification history') }}</h2>
                <p class="mt-1 text-xs text-muted">{{ __('Your :scope attempts are shown here.', ['scope' => strtolower($scopeLabel)]) }}</p>
            </div>
            <a href="{{ $scope === 'business' ? route('seller.onboarding') : route('profile.edit') }}" wire:navigate
               class="inline-flex min-h-9 items-center gap-2 rounded-xl border border-line bg-surface px-3 py-2 text-xs font-bold text-txt transition hover:border-primary/40 hover:text-primary">
                {{ $scope === 'business' ? __('Business onboarding') : __('Profile settings') }}
                <flux:icon.arrow-up-right class="size-3.5" />
            </a>
        </div>

        @forelse ($history as $item)
            <article wire:key="verification-history-{{ $item->getKey() }}" class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-line bg-surface p-4 shadow-sm">
                <div>
                    <p class="text-sm font-bold text-txt">
                        {{ \Illuminate\Support\Str::headline($item->status->value) }}
                        <span class="font-normal text-muted">· {{ __('Attempt :number', ['number' => $item->attempts]) }}</span>
                    </p>
                    <p class="mt-1 text-xs text-muted">{{ __('Started :date', ['date' => $item->created_at->format('M j, Y · H:i')]) }}</p>
                </div>
                <span class="rounded-full bg-surface-2 px-2.5 py-1 text-[10px] font-bold text-muted">
                    {{ $item->provider === 'manual' ? __('Document review') : ucfirst($item->provider) }}
                </span>
            </article>
        @empty
            <div class="rounded-2xl border border-dashed border-line bg-surface p-6 text-sm text-muted">
                {{ __('No verification attempts for this account yet.') }}
            </div>
        @endforelse
    </section>
</div>
