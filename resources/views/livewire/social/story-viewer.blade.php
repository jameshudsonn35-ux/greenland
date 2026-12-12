<div>
    @if ($stories->isNotEmpty())
        <section aria-labelledby="seller-stories-title">
            <x-dashboard.section-head
                id="seller-stories-title"
                :title="__('Seller stories')"
                :subtitle="__('Quick updates from stores you can explore.')"
                :href="saferoute('marketplace.index')"
                :link="__('Discover stores')"
            />

            <div class="-mx-1 flex snap-x snap-mandatory gap-3 overflow-x-auto px-1 pb-2 no-scrollbar">
                @foreach ($stories as $sellerStories)
                    @php
                        $latestStory = $sellerStories->last();
                        $firstUnseenStory = $sellerStories->first(fn ($story) => $story->viewer_has_seen === 0) ?? $latestStory;
                        $allStoriesSeen = $sellerStories->every(fn ($story) => $story->viewer_has_seen > 0);
                        $seller = $latestStory->user;
                        $store = $seller->sellerProfile;
                    @endphp

                    <button
                        type="button"
                        wire:click="openStory({{ $firstUnseenStory->id }})"
                        wire:key="seller-story-{{ $store->id }}"
                        aria-label="{{ __('View stories from :store', ['store' => $store->store_name]) }}"
                        class="flex w-20 shrink-0 snap-start flex-col items-center gap-2 rounded-xl p-1 text-center focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40"
                    >
                        <span @class([
                            'grid size-[4.5rem] place-items-center rounded-full p-[2.5px]',
                            'bg-primary bg-story-ring' => ! $allStoriesSeen,
                            'bg-line' => $allStoriesSeen,
                        ])>
                            <span class="grid size-full place-items-center rounded-full bg-surface p-[3px]">
                                <x-ui.avatar
                                    :name="$seller->name"
                                    :initials="$seller->initials()"
                                    :src="$seller->avatarUrl()"
                                    size="lg"
                                    class="size-full"
                                />
                            </span>
                        </span>

                        <span class="w-full truncate text-[11px] font-bold text-txt">{{ $store->store_name }}</span>

                        @unless ($allStoriesSeen)
                            <span class="-mt-1 text-[10px] font-semibold text-primary-ink">{{ __('New updates') }}</span>
                        @endunless
                    </button>
                @endforeach
            </div>
        </section>
    @endif

    @if ($activeStory)
        <div
            x-data
            x-trap.noscroll="true"
            x-on:click.self="$wire.closeViewer()"
            x-on:keydown.escape.window="$wire.closeViewer()"
            x-on:keydown.arrow-left.window="$wire.previousStory()"
            x-on:keydown.arrow-right.window="$wire.nextStory()"
            class="fixed inset-0 z-[80] grid place-items-center bg-slate-950/85 p-3 backdrop-blur-sm sm:p-5"
            role="dialog"
            aria-modal="true"
            aria-label="{{ __('Seller story') }}"
        >
            <div class="relative w-full max-w-sm overflow-hidden rounded-3xl bg-slate-950 shadow-lift ring-1 ring-white/10">
                <div class="relative aspect-[9/16] max-h-[88dvh] w-full overflow-hidden" style="background: {{ $activeStory->safe_background }}">

                    @if ($activeStory->image_url)
                        <img
                            src="{{ $activeStory->image_url }}"
                            alt="{{ __('Story from :store', ['store' => $activeStory->user->sellerProfile->store_name]) }}"
                            class="absolute inset-0 size-full object-contain"
                        >
                    @endif

                    {{-- Readability scrim --}}
                    <div class="pointer-events-none absolute inset-0 bg-gradient-to-b from-black/55 via-transparent to-black/85"></div>

                    {{-- Tap zones: left third = previous, right third = next --}}
                    @if ($hasPrevious)
                        <button type="button" wire:click="previousStory" aria-label="{{ __('Previous story') }}"
                                class="group absolute inset-y-20 left-0 z-[5] flex w-1/3 items-center justify-start pl-2 text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-white/70">
                            <span class="grid size-9 place-items-center rounded-full bg-black/35 opacity-70 transition group-hover:opacity-100">
                                <x-lucide-chevron-left class="size-5" aria-hidden="true" />
                            </span>
                        </button>
                    @endif

                    @if ($hasNext)
                        <button type="button" wire:click="nextStory" aria-label="{{ __('Next story') }}"
                                class="group absolute inset-y-20 right-0 z-[5] flex w-1/3 items-center justify-end pr-2 text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-white/70">
                            <span class="grid size-9 place-items-center rounded-full bg-black/35 opacity-70 transition group-hover:opacity-100">
                                <x-lucide-chevron-right class="size-5" aria-hidden="true" />
                            </span>
                        </button>
                    @endif

                    {{-- Header --}}
                    <div class="absolute inset-x-0 top-0 z-20 p-3 sm:p-4">
                        <div class="mb-3 flex gap-1" aria-label="{{ __('Story :current of :total', ['current' => $activeStoryIndex + 1, 'total' => $activeStories->count()]) }}">
                            @foreach ($activeStories as $frame)
                                <span @class([
                                    'h-1 flex-1 rounded-full',
                                    'bg-white' => $frame->is($activeStory),
                                    'bg-white/35' => ! $frame->is($activeStory),
                                ])></span>
                            @endforeach
                        </div>

                        <div class="flex items-center gap-2.5 text-white">
                            <x-ui.avatar
                                :name="$activeStory->user->name"
                                :initials="$activeStory->user->initials()"
                                :src="$activeStory->user->avatarUrl()"
                                size="sm"
                            />
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-xs font-extrabold">{{ $activeStory->user->sellerProfile->store_name }}</span>
                                <span class="mt-0.5 block text-[11px] text-white/70">{{ $activeStory->published_at?->diffForHumans() }}</span>
                            </span>
                            <button type="button" wire:click="closeViewer" aria-label="{{ __('Close story') }}"
                                    class="grid size-9 shrink-0 place-items-center rounded-xl bg-black/40 text-white transition hover:bg-black/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/70">
                                <x-lucide-x class="size-4" aria-hidden="true" />
                            </button>
                        </div>
                    </div>

                    {{-- Caption + store link (the block lets taps through to the zones behind it) --}}
                    <div class="pointer-events-none absolute inset-x-0 bottom-0 z-10 space-y-4 p-4 sm:p-5">
                        @if ($activeStory->caption)
                            <p class="max-h-24 overflow-y-auto text-sm font-semibold leading-relaxed text-white drop-shadow">{{ $activeStory->caption }}</p>
                        @endif

                        <a
                            href="{{ route('store.show', ['slug' => $activeStory->user->sellerProfile->slug]) }}"
                            class="pointer-events-auto flex min-h-11 items-center justify-center gap-2 rounded-xl bg-white px-4 text-sm font-extrabold text-slate-950 transition hover:bg-white/90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/70"
                        >
                            <x-lucide-store class="size-4" aria-hidden="true" />
                            {{ __('View store') }}
                            <x-lucide-arrow-up-right class="size-4" aria-hidden="true" />
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>