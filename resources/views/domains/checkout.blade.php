<x-dynamic-component
    :component="auth()->check() ? config('marketplace.layouts.member') : config('marketplace.layouts.guest')"
    :title="__('Register domain')"
>
    <div class="mx-auto max-w-3xl space-y-5">
        <a href="{{ route('domains.app.index') }}" class="inline-flex items-center gap-2 text-xs font-bold text-muted hover:text-primary">
            <flux:icon.arrow-left variant="outline" class="size-4" />
            {{ __('Back to domain search') }}
        </a>

        <section class="rounded-3xl border border-line bg-surface p-5 sm:p-8">
            <span class="inline-flex items-center gap-2 rounded-full border border-line bg-surface-2 px-3 py-1.5 text-xs font-extrabold text-primary">
                <flux:icon.shield-check variant="outline" class="size-4" />
                {{ __('Domain registration') }}
            </span>
            <h1 class="mt-4 text-2xl font-extrabold tracking-tight text-txt">{{ __('Register :domain', ['domain' => $domain]) }}</h1>

            @if(session('error'))
                <div class="mt-5 rounded-2xl border border-danger/25 bg-danger/10 p-4 text-sm text-danger" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            @unless($ready)
                <div class="mt-6 flex items-start gap-3 rounded-2xl border border-warning/25 bg-warning/10 p-5">
                    <flux:icon.clock variant="outline" class="mt-0.5 size-5 shrink-0 text-warning" />
                    <div>
                        <h2 class="text-sm font-extrabold text-txt">{{ __('Registration is not open yet') }}</h2>
                        <p class="mt-1 text-sm leading-relaxed text-muted">
                            {{ __('Live availability, registrant review and provider checkout are preparing. No funds are held or charged.') }}
                        </p>
                    </div>
                </div>
            @endunless

            <form method="POST" action="{{ route('domains.checkout.store') }}" class="mt-6 space-y-5">
                @csrf
                <input type="hidden" name="domain" value="{{ $domain }}">

                <section class="grid gap-4 rounded-2xl border border-line bg-surface-2 p-5 sm:grid-cols-2">
                    <div>
                        <label class="text-xs font-bold text-muted">{{ __('Registration period') }}</label>
                        <select name="years" class="mt-2 h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm font-bold text-txt">
                            @for($year = 1; $year <= 5; $year++)
                                <option value="{{ $year }}">{{ $year }} {{ trans_choice('year|years', $year) }}</option>
                            @endfor
                        </select>
                    </div>
                    <div>
                        <label class="text-xs font-bold text-muted">{{ __('Domain privacy') }}</label>
                        <label class="mt-2 flex h-11 items-center gap-2 rounded-xl border border-line bg-surface px-3 text-sm">
                            <input type="checkbox" name="privacy" value="1" class="size-4 rounded accent-[var(--primary)]">
                            {{ __('Request where supported') }}
                        </label>
                    </div>
                </section>

                <section class="space-y-3 rounded-2xl border border-line bg-surface-2 p-5">
                    <h2 class="text-sm font-extrabold text-txt">{{ __('Registrant details') }}</h2>
                    <p class="text-sm leading-relaxed text-muted">
                        {{ __('Registrant details and identity verification will be required before a registrar can accept registration. These details are shared with the registrar only as required.') }}
                    </p>
                </section>

                <label class="flex items-start gap-3 rounded-2xl border border-line p-4 text-sm">
                    <input type="checkbox" name="terms" value="1" required class="mt-0.5 size-4 rounded accent-[var(--primary)]">
                    <span>{{ __('I understand that availability and renewal terms can change and accept the domain registration terms.') }}</span>
                </label>

                <button type="submit"
                    class="inline-flex min-h-12 w-full items-center justify-center rounded-xl bg-primary px-5 text-sm font-extrabold text-primary-foreground shadow-sm transition hover:bg-primary-hover focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary disabled:cursor-not-allowed disabled:opacity-50"
                    @disabled(!$ready)>
                    {{ __('Continue registration') }}
                </button>
            </form>
        </section>
    </div>
</x-dynamic-component>
