@php
    $chip = 'inline-block rounded-full bg-primary/15 px-[0.7rem] py-[0.3rem] text-[0.7rem] font-extrabold text-slate-800';
@endphp

<x-home.how.window>
    <div class="flex items-center justify-between">
        <span class="text-[0.72rem] font-semibold text-slate-500">{{ __('Wallet') }}</span>
        <span class="{{ $chip }} group-data-[state=on]/step:anim-pop" style="--pd: 1.1s;">{{ __('+$50.00 added') }}</span>
    </div>

    <div class="mt-[0.3rem] text-[1.9rem] font-extrabold">$50.00</div>

    <div class="mt-[0.7rem] h-2 overflow-hidden rounded-md bg-slate-200">
        <span class="block h-full w-[72%] origin-left rounded-md bg-primary group-data-[state=on]/step:anim-growx"></span>
    </div>

    <div class="mt-3 flex gap-1.5">
        @foreach (['USD', 'NGN', 'EUR', 'GBP'] as $i => $currency)
            <span
                class="rounded-full bg-slate-100 px-[0.6rem] py-1 text-[0.7rem] font-extrabold group-data-[state=on]/step:anim-slide"
                style="--pd: {{ number_format(1.4 + $i * 0.15, 2) }}s;"
            >{{ $currency }}</span>
        @endforeach
    </div>
</x-home.how.window>