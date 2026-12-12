<x-layouts::app :title="__($pageTitle)">
    <section class="mx-auto max-w-3xl rounded-3xl border border-line bg-surface p-6 shadow-soft sm:p-8">
        <p class="text-[10px] font-extrabold uppercase tracking-[0.16em] text-primary">{{ __('Application page') }}</p>
        <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-txt sm:text-3xl">{{ __($pageTitle) }}</h1>
        <p class="mt-3 max-w-2xl text-sm leading-relaxed text-muted">
            {{ __('This app route is registered and ready for its page implementation.') }}
        </p>

        <div class="mt-6 rounded-2xl border border-line bg-surface-2 px-4 py-3">
            <p class="text-[9px] font-extrabold uppercase tracking-[0.12em] text-muted">{{ __('Route name') }}</p>
            <code class="mt-1 block break-all text-sm font-bold text-txt">{{ $routeName }}</code>
        </div>

        <a href="{{ route('dashboard') }}" wire:navigate class="mt-6 inline-flex min-h-10 items-center justify-center rounded-xl bg-primary px-4 text-xs font-extrabold text-white transition hover:bg-primary-hover">
            {{ __('Back to overview') }}
        </a>
    </section>
</x-layouts::app>
