@php
    $chip = 'inline-block rounded-full bg-primary/15 px-[0.7rem] py-[0.3rem] text-[0.7rem] font-extrabold text-slate-800';
@endphp

<x-home.how.window>
    <div class="text-[0.72rem] font-semibold text-slate-500">{{ __('Order chat') }}</div>

    <div class="mt-[0.55rem] inline-block rounded-[1rem_1rem_1rem_0.3rem] bg-slate-100 px-[0.8rem] py-[0.55rem] text-[0.8rem] font-semibold group-data-[state=on]/step:anim-pop" style="--pd: 0.3s;">
        {{ __('Your order is ready.') }}
    </div>

    <div class="my-[0.55rem] flex items-center justify-between rounded-[0.8rem] border-2 border-dashed border-primary bg-primary/10 px-[0.8rem] py-[0.6rem] group-data-[state=on]/step:anim-pop" style="--pd: 1s;">
        <span class="text-[0.72rem] font-semibold text-slate-500">{{ __('Your code') }}</span>
        <b class="font-mono text-[0.95rem] tracking-[0.06em]">GL-4821-7790</b>
    </div>

    <span class="{{ $chip }} group-data-[state=on]/step:anim-pop" style="--pd: 1.6s;">{{ __('Delivered') }}</span>
</x-home.how.window>