@php
    $row = 'mt-2 flex items-center gap-[0.6rem] rounded-[0.8rem] border-2 px-[0.6rem] py-2';
    $avatar = 'grid size-[30px] shrink-0 place-items-center rounded-full text-[0.65rem] font-extrabold text-white';
@endphp

<x-home.how.window>
    <div class="text-[0.72rem] font-semibold text-slate-500">{{ __('Pick a seller') }}</div>

    {{-- Selected seller --}}
    <div class="{{ $row }} border-primary bg-primary/10 group-data-[state=on]/step:anim-pick" style="--pd: 0.3s;">
        <span class="{{ $avatar }} bg-primary text-primary-foreground">VI</span>
        <div>
            <div class="text-[0.85rem] font-extrabold">Vino</div>
            <div class="text-[0.72rem] font-semibold text-slate-500">{{ __('Instant · 4.9 rating') }}</div>
        </div>
        <span class="grid size-[18px] shrink-0 place-items-center rounded-full bg-primary text-primary-foreground group-data-[state=on]/step:anim-pop" style="--pd: 1.9s;">
            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5.5 12.5 4.2 4.2 8.8-9"/></svg>
        </span>
        <b class="ms-auto text-[0.8rem]">$21.00</b>
    </div>

    <div class="{{ $row }} border-slate-200 group-data-[state=on]/step:anim-slide" style="--pd: 0.5s;">
        <span class="{{ $avatar }} bg-sky-500">AM</span>
        <div>
            <div class="text-[0.85rem] font-extrabold">Alex Morgan</div>
            <div class="text-[0.72rem] font-semibold text-slate-500">{{ __('Instant · 4.8 rating') }}</div>
        </div>
        <b class="ms-auto text-[0.8rem]">$22.50</b>
    </div>

    <div class="{{ $row }} border-slate-200 group-data-[state=on]/step:anim-slide" style="--pd: 0.7s;">
        <span class="{{ $avatar }} bg-amber-500">PV</span>
        <div>
            <div class="text-[0.85rem] font-extrabold">PrimeVault</div>
            <div class="text-[0.72rem] font-semibold text-slate-500">{{ __('1–2 hours · 4.7 rating') }}</div>
        </div>
        <b class="ms-auto text-[0.8rem]">$23.00</b>
    </div>
</x-home.how.window>