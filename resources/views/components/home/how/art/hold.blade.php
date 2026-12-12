@php
    $chip = 'inline-block rounded-full bg-primary/15 px-[0.7rem] py-[0.3rem] text-[0.7rem] font-extrabold text-slate-800';
@endphp

<x-home.how.window>
    <div class="flex items-center justify-between gap-3">
        <span class="text-left text-[0.7rem] font-semibold leading-[1.3] text-slate-500">
            {{ __('Your wallet') }}<br><b class="text-[0.95rem] text-slate-900">$21.00</b>
        </span>

        <span class="relative h-0 flex-1 border-t-2 border-dashed border-slate-300">
            <span class="absolute -top-[7px] left-[calc(100%-12px)] size-3 rounded-full bg-amber-500 group-data-[state=on]/step:anim-coin"></span>
        </span>

        <span class="grid size-[52px] shrink-0 place-items-center rounded-full bg-slate-900 text-white">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="5" y="11" width="14" height="9" rx="2"/>
                <path class="[transform-box:fill-box] group-data-[state=on]/step:anim-shut" d="M8 11V8a4 4 0 0 1 8 0v3"/>
            </svg>
        </span>
    </div>

    <div class="mt-4 text-center">
        <span class="{{ $chip }} group-data-[state=on]/step:anim-pop" style="--pd: 2.1s;">{{ __('On hold until you confirm') }}</span>
    </div>
</x-home.how.window>