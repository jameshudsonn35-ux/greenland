@php
    $chip = 'inline-block rounded-full bg-primary/15 px-[0.7rem] py-[0.3rem] text-[0.7rem] font-extrabold text-slate-800';
@endphp

<x-home.how.window>
    <div class="text-[0.72rem] font-semibold text-slate-500">{{ __('Is everything as described?') }}</div>

    <div class="mt-[0.7rem] flex gap-2">
        <div class="flex-1 rounded-[0.7rem] bg-primary p-[0.6rem] text-center text-[0.8rem] font-extrabold text-primary-foreground group-data-[state=on]/step:anim-press" style="--pd: 1s;">
            {{ __('Confirm delivery') }}
        </div>
        <div class="flex-1 rounded-[0.7rem] border-2 border-slate-200 p-[0.55rem] text-center text-[0.8rem] font-extrabold">
            {{ __('Report a problem') }}
        </div>
    </div>

    <div class="mt-3">
        <span class="{{ $chip }} group-data-[state=on]/step:anim-pop" style="--pd: 1.5s;">{{ __('Seller paid') }}</span>
    </div>

    <div class="mt-[0.8rem] flex gap-1 text-amber-500">
        @foreach (range(0, 4) as $i)
            <svg class="size-5 group-data-[state=on]/step:anim-star" style="--i: {{ $i }};" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="m12 3.6 2.6 5.4 5.9.8-4.3 4.1 1 5.9-5.2-2.8-5.2 2.8 1-5.9L3.5 9.8l5.9-.8Z"/>
            </svg>
        @endforeach
    </div>
</x-home.how.window>