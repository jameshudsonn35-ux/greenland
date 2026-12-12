@php
    $field = 'mt-[0.55rem] min-h-[2.4rem] rounded-[0.7rem] border-2 border-slate-200 px-3 py-[0.55rem] text-[0.85rem] font-bold';
    $chip = 'inline-block rounded-full bg-primary/15 px-[0.7rem] py-[0.3rem] text-[0.7rem] font-extrabold text-slate-800';
@endphp

<x-home.how.window>
    <div class="text-[0.72rem] font-semibold text-slate-500">{{ __('Create your account') }}</div>

    <div class="{{ $field }}">
        <span class="inline-block w-[13ch] overflow-hidden whitespace-nowrap border-r-2 border-slate-900 align-bottom font-mono group-data-[state=on]/step:anim-type">you@email.com</span>
    </div>

    <div class="{{ $field }} group-data-[state=on]/step:anim-fade" style="--pd: 1.9s;">••••••••</div>

    <div class="mt-[0.7rem] rounded-[0.7rem] bg-primary p-[0.6rem] text-center text-[0.8rem] font-extrabold text-primary-foreground group-data-[state=on]/step:anim-press" style="--pd: 2.2s;">
        {{ __('Create account') }}
    </div>

    <div class="mt-3 text-center">
        <span class="{{ $chip }} group-data-[state=on]/step:anim-pop" style="--pd: 2.6s;">{{ __('Welcome to Greenland') }}</span>
    </div>
</x-home.how.window>