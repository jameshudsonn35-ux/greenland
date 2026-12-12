@php
    $panel = config('greenland.auth_panel');
    $steps = [
        ['label' => 'Paid', 'state' => 'done'],
        ['label' => 'Delivered', 'state' => 'done'],
        ['label' => 'You confirm', 'state' => 'current'],
        ['label' => 'Seller paid', 'state' => 'todo'],
    ];
@endphp

{{-- Desktop brand panel. Adapts to viewport height so nothing is ever clipped. --}}
<aside {{ $attributes->class('relative hidden flex-col justify-between overflow-hidden rounded-3xl p-8 text-white lg:flex xl:p-10') }}>

    <x-auth.backdrop />

    {{-- Top bar --}}
    <div class="relative flex items-center justify-between gap-4">
        <a href="{{ route('home') }}" class="flex items-center gap-3 text-lg font-semibold" wire:navigate>
            <span class="grid size-10 place-items-center rounded-xl bg-white/10 ring-1 ring-white/25 backdrop-blur">
                <x-app-logo-icon class="h-6 fill-current text-white" />
            </span>
            {{ setting('site.name', config('app.name')) }}
        </a>

        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1.5 text-xs font-medium ring-1 ring-white/15 backdrop-blur">
            <flux:icon.lock-closed class="size-3.5" />
            {{ __('Secure sign-in') }}
        </span>
    </div>

    {{-- Showcase: static sample visual. Hidden on short screens. --}}
    <div class="relative my-6 flex min-h-0 flex-1 items-center justify-center " aria-hidden="true">
        <div class="relative w-full max-w-sm select-none">

            {{-- Floating wallet chip --}}
            <div class="absolute -top-5 end-0 z-10 flex items-center gap-2 rounded-xl bg-white px-3 py-2 text-neutral-900 shadow-xl shadow-black/30">
                <span class="grid size-7 place-items-center rounded-lg bg-primary text-primary-foreground">
                    <flux:icon.wallet class="size-4" />
                </span>
                <div class="leading-tight">
                    <p class="text-[10px] text-neutral-500">{{ __('Wallet balance') }}</p>
                    <p class="text-xs font-bold">$1,245.50</p>
                </div>
            </div>

            {{-- Listing card --}}
            <div class="relative rounded-2xl bg-white/10 p-4 shadow-2xl shadow-black/25 ring-1 ring-white/20 backdrop-blur-md">
                <div class="flex items-center gap-3">
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-white/15 ring-1 ring-white/20">
                        <flux:icon.paper-airplane class="size-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold">Telegram Premium — 12 months</p>
                        <p class="mt-0.5 flex items-center gap-1 text-xs text-white/70">
                            <flux:icon.check-badge variant="solid" class="size-4 text-white" />
                            Vino · {{ __('Verified seller') }}
                        </p>
                    </div>
                </div>

                <div class="mt-4 flex items-end justify-between gap-3">
                    <p class="text-2xl font-extrabold tracking-tight">$21.00</p>
                    <div class="flex gap-1.5 text-[11px] font-semibold">
                        <span class="inline-flex items-center gap-1 rounded-full bg-white/15 px-2.5 py-1 ring-1 ring-white/15">
                            <flux:icon.bolt class="size-3.5" /> {{ __('Instant') }}
                        </span>
                        <span class="inline-flex items-center gap-1 rounded-full bg-white/15 px-2.5 py-1 ring-1 ring-white/15">
                            <flux:icon.star variant="solid" class="size-3.5" /> 4.9
                        </span>
                    </div>
                </div>
            </div>

            {{-- Order tracker --}}
            <div class="relative -mt-2 ms-6 rounded-2xl bg-black/30 p-4 shadow-xl shadow-black/20 ring-1 ring-white/15 backdrop-blur-md">
                <div class="flex items-center justify-between text-[11px]">
                    <span class="font-semibold">{{ __('Order') }} #GL-10482</span>
                    <span class="text-white/60">{{ __('Order protection') }}</span>
                </div>

                <ol class="mt-4 grid grid-cols-4 gap-1 text-center">
                    @foreach ($steps as $i => $step)
                        <li @class([
                            'relative space-y-2',
                            'after:absolute after:top-3 after:h-px after:start-[calc(50%+1rem)] after:w-[calc(100%-1.75rem)]' => ! $loop->last,
                            'after:bg-white/60' => ! $loop->last && $step['state'] === 'done',
                            'after:bg-white/20' => ! $loop->last && $step['state'] !== 'done',
                        ])>
                            <span @class([
                                'mx-auto grid size-6 place-items-center rounded-full text-[10px] font-bold',
                                'bg-white text-neutral-900' => $step['state'] === 'done',
                                'bg-white/20 ring-2 ring-white' => $step['state'] === 'current',
                                'bg-white/10 text-white/50' => $step['state'] === 'todo',
                            ])>
                                @if ($step['state'] === 'done')
                                    <flux:icon.check variant="micro" class="size-3.5" />
                                @else
                                    {{ $i + 1 }}
                                @endif
                            </span>
                            <p @class([
                                'text-[10px] leading-tight',
                                'font-semibold' => $step['state'] !== 'todo',
                                'text-white/50' => $step['state'] === 'todo',
                            ])>{{ __($step['label']) }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </div>

    {{-- Copy --}}
    <div class="relative max-w-xl space-y-5">
        <h2 class="text-balance text-3xl font-extrabold leading-[1.1] tracking-tight xl:text-4xl">
            {{ __($panel['headline']) }}
        </h2>

        <p class="max-w-md text-sm leading-relaxed text-white/75 [@media(max-height:699px)]:hidden">
            {{ __($panel['description']) }}
        </p>

        <ul class="flex flex-wrap gap-2">
            @foreach ($panel['points'] as $point)
                <li class="inline-flex items-center gap-2 rounded-full bg-white/10 py-1.5 pe-3.5 ps-2.5 text-xs font-medium ring-1 ring-white/15 backdrop-blur">
                    <flux:icon :name="$point['icon']" class="size-4 text-[color:var(--primary)]" />
                    {{ __($point['title']) }}
                </li>
            @endforeach
        </ul>
    </div>
</aside>