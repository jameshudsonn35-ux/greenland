<div class="space-y-6">
    <header class="relative isolate overflow-hidden rounded-[2rem] bg-gradient-to-br from-primary-deep via-primary to-primary-hover px-5 py-7 text-white shadow-soft sm:px-8 sm:py-9 lg:px-10">
        <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
            <div class="absolute -right-48 top-1/2 size-[28rem] -translate-y-1/2 rounded-full border border-white/10">
                <div class="absolute inset-8 rounded-full border border-white/10"></div>
                <div class="absolute inset-16 rounded-full border border-white/10"></div>
                <div class="absolute inset-24 rounded-full border border-white/10"></div>
            </div>
            <div class="absolute -right-20 -top-32 size-80 rounded-full bg-white/10 blur-3xl"></div>
            <div class="absolute -bottom-36 left-1/3 size-72 rounded-full bg-emerald-300/10 blur-3xl"></div>
        </div>

        <div class="relative flex flex-wrap items-end justify-between gap-6">
            <div class="max-w-2xl">
                <p class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-wide text-white">
                    <flux:icon.megaphone class="size-3.5" />
                    {{ __('Business workspace') }}
                </p>
                <h1 class="mt-4 text-3xl font-extrabold leading-tight tracking-tight text-white sm:text-4xl">{{ __('Stories and promotions') }}</h1>
                <p class="mt-3 max-w-xl text-sm leading-relaxed text-white/80 sm:text-base">
                    {{ __('Share a quick update or promotion with customers. Stories appear in the seller story viewer for 24 hours.') }}
                </p>
            </div>
            @if ($canCreate)
                <button type="button" wire:click="openCreate" class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-white px-4 text-xs font-extrabold text-primary-deep transition hover:bg-white/90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                    <flux:icon.plus class="size-4" />
                    {{ __('Create a story') }}
                </button>
            @elseif ($profile->status !== 'active')
                <a href="{{ route('seller.profile.edit') }}" wire:navigate class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-white px-4 text-xs font-extrabold text-primary-deep transition hover:bg-white/90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                    <flux:icon.building-storefront class="size-4" />
                    {{ __('Finish setting up your store') }}
                </a>
            @else
                <a href="{{ route('seller.plan') }}" wire:navigate class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-white px-4 text-xs font-extrabold text-primary-deep transition hover:bg-white/90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                    <flux:icon.arrow-up-right class="size-4" />
                    {{ __('Review seller plan') }}
                </a>
            @endif
        </div>
    </header>

    @if (session('status'))
        <x-ui.alert variant="success" title="{{ __('Changes saved') }}" icon="check">
            {{ session('status') }}
        </x-ui.alert>
    @endif

    @if ($profile->status !== 'active')
        <x-ui.alert variant="warning" :title="__('Your storefront is not live yet')">
            {{ __('Publish your store profile before creating stories. Customers can only see stories from active storefronts.') }}
            <x-slot:actions>
                <a href="{{ route('seller.profile.edit') }}" wire:navigate>{{ __('Finish store setup') }}</a>
            </x-slot:actions>
        </x-ui.alert>
    @endif

    @if ($errors->has('story'))
        <x-ui.alert variant="danger" :title="__('Story update failed')">
            {{ $errors->first('story') }}
        </x-ui.alert>
    @endif

    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="{{ __('Story performance') }}">
        <article class="flex min-h-24 items-center gap-3 rounded-2xl border border-line bg-surface p-4 shadow-soft">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-success-soft text-success-ink"><flux:icon.play class="size-5" /></span>
            <span class="min-w-0">
                <span class="block text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ __('Live stories') }}</span>
                <span class="mt-1 block text-2xl font-extrabold tabular-nums text-txt">{{ number_format($liveStoryCount) }}</span>
            </span>
        </article>
        <article class="flex min-h-24 items-center gap-3 rounded-2xl border border-line bg-surface p-4 shadow-soft">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary-soft text-primary"><flux:icon.eye class="size-5" /></span>
            <span class="min-w-0">
                <span class="block text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ __('Views this month') }}</span>
                <span class="mt-1 block text-2xl font-extrabold tabular-nums text-txt">{{ number_format($totalViews) }}</span>
            </span>
        </article>
        <article class="flex min-h-24 items-center gap-3 rounded-2xl border border-line bg-surface p-4 shadow-soft">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-info-soft text-info-ink"><flux:icon.clock class="size-5" /></span>
            <span class="min-w-0">
                <span class="block text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ __('Published this month') }}</span>
                <span class="mt-1 block text-2xl font-extrabold tabular-nums text-txt">{{ number_format($storiesThisMonth) }}</span>
            </span>
        </article>
        <article class="flex min-h-24 items-center gap-3 rounded-2xl border border-line bg-surface p-4 shadow-soft">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-warning-soft text-warning-ink"><flux:icon.megaphone class="size-5" /></span>
            <span class="min-w-0">
                <span class="block text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ __('Monthly allowance') }}</span>
                @if ($storyLimit === null)
                    <span class="mt-1 block text-2xl font-extrabold text-txt">{{ __('Unlimited') }}</span>
                @else
                    <span class="mt-1 block text-2xl font-extrabold tabular-nums text-txt">{{ number_format($remainingStories) }} <span class="text-sm font-bold text-muted">{{ __('left') }}</span></span>
                    <span class="mt-0.5 block text-[10px] text-muted">{{ trans_choice(':used used of :limit this month|:used used of :limit this month', $storiesThisMonth, ['used' => $storiesThisMonth, 'limit' => $storyLimit]) }}</span>
                @endif
            </span>
        </article>
    </section>

    <section class="space-y-4" aria-labelledby="seller-stories-list-title">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 id="seller-stories-list-title" class="text-lg font-extrabold tracking-tight text-txt">{{ __('Your store stories') }}</h2>
                <p class="mt-1 text-xs text-muted">{{ __('Recent promotions and updates from your storefront.') }}</p>
            </div>
            <a href="{{ $storeUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-9 items-center gap-1.5 rounded-lg px-2.5 text-xs font-extrabold text-primary transition hover:bg-primary/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                {{ __('View storefront') }}
                <flux:icon.arrow-top-right-on-square class="size-3.5" />
            </a>
        </div>

        @if ($stories->isEmpty())
            <div class="flex min-h-72 flex-col items-center justify-center rounded-3xl border border-dashed border-line bg-surface px-5 py-10 text-center">
                <span class="grid size-14 place-items-center rounded-2xl bg-primary-soft text-primary"><flux:icon.megaphone class="size-6" /></span>
                <h3 class="mt-4 text-base font-extrabold text-txt">{{ __('Give customers a reason to visit') }}</h3>
                <p class="mt-1 max-w-md text-sm leading-relaxed text-muted">{{ __('Post a short update, highlight a new offer, or let customers know what is happening at your store. Each story stays visible for 24 hours.') }}</p>
                @if ($canCreate)
                    <button type="button" wire:click="openCreate" class="mt-5 inline-flex min-h-10 items-center justify-center gap-2 rounded-xl bg-primary px-4 text-xs font-extrabold text-primary-foreground transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                        <flux:icon.plus class="size-4" />
                        {{ __('Create your first story') }}
                    </button>
                @elseif ($profile->status !== 'active')
                    <a href="{{ route('seller.profile.edit') }}" wire:navigate class="mt-5 inline-flex min-h-10 items-center justify-center gap-2 rounded-xl bg-primary px-4 text-xs font-extrabold text-primary-foreground transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                        {{ __('Finish setting up your store') }}
                    </a>
                @else
                    <a href="{{ route('seller.plan') }}" wire:navigate class="mt-5 inline-flex min-h-10 items-center justify-center gap-2 rounded-xl bg-primary px-4 text-xs font-extrabold text-primary-foreground transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                        {{ __('Explore seller plans') }}
                    </a>
                @endif
            </div>
        @else
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($stories as $story)
                    @php
                        $isLive = $story->status === \App\Enums\StoryStatus::Active && $story->published_at?->isPast() && $story->expires_at?->isFuture();
                        $isExpired = $story->status === \App\Enums\StoryStatus::Active && $story->expires_at?->isPast();
                        $statusLabel = $isLive ? __('Live now') : ($isExpired ? __('Expired') : $story->status->label());
                        $statusTone = $isLive ? 'bg-success-soft text-success-ink' : ($story->status === \App\Enums\StoryStatus::Removed ? 'bg-danger-soft text-danger-ink' : 'bg-surface/90 text-muted');
                    @endphp
                    <article wire:key="seller-story-{{ $story->getKey() }}" class="group overflow-hidden rounded-2xl border border-line bg-surface shadow-soft transition hover:-translate-y-0.5 hover:border-primary/30 hover:shadow-lift">
                        <div class="relative mx-auto aspect-[9/16] max-h-[28rem] overflow-hidden" style="background: {{ $story->safe_background }}">
                            @if ($story->image_url)
                                <img src="{{ $story->image_url }}" alt="{{ __('Story image for :store', ['store' => $profile->store_name]) }}" class="absolute inset-0 size-full object-contain">
                            @endif
                            <div class="pointer-events-none absolute inset-0 bg-gradient-to-b from-black/50 via-transparent to-black/85"></div>
                            <span class="absolute left-3 top-3 inline-flex rounded-full px-2.5 py-1 text-[10px] font-extrabold {{ $statusTone }}">{{ $statusLabel }}</span>
                            <span class="absolute right-3 top-3 inline-flex items-center gap-1 rounded-full bg-black/35 px-2.5 py-1 text-[10px] font-bold text-white">
                                <flux:icon.eye class="size-3" />
                                {{ number_format($story->views_count) }}
                            </span>
                            <div class="absolute inset-x-0 bottom-0 space-y-2.5 p-4 text-white">
                                <p class="text-xs font-bold text-white/75">{{ $profile->store_name }}</p>
                                @if ($story->caption)
                                    <p class="line-clamp-4 text-sm font-semibold leading-relaxed drop-shadow">{{ $story->caption }}</p>
                                @else
                                    <p class="text-sm font-semibold leading-relaxed text-white/85">{{ __('A store update') }}</p>
                                @endif
                                <p class="text-[10px] font-semibold text-white/70">
                                    @if ($isLive)
                                        {{ __('Expires :time', ['time' => $story->expires_at->diffForHumans()]) }}
                                    @else
                                        {{ __('Published :time', ['time' => $story->published_at?->diffForHumans()]) }}
                                    @endif
                                </p>
                            </div>
                        </div>
                        @if ($isLive)
                            <div class="flex items-center justify-between gap-3 border-t border-line px-4 py-3">
                                <span class="text-[11px] font-semibold text-muted">{{ __('Visible to customers now') }}</span>
                                <button type="button" wire:click="removeStory({{ $story->getKey() }})" wire:loading.attr="disabled" wire:target="removeStory({{ $story->getKey() }})" class="inline-flex min-h-9 items-center gap-1.5 rounded-lg px-2.5 text-xs font-extrabold text-danger transition hover:bg-danger-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger/40 disabled:opacity-50">
                                    <flux:icon.x-mark class="size-3.5" />
                                    {{ __('Remove') }}
                                </button>
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    @if ($showCreateForm)
        <div x-data x-on:keydown.escape.window="$wire.closeCreate()" class="fixed inset-0 z-[70] flex items-end justify-center bg-slate-950/50 p-0 backdrop-blur-sm sm:items-center sm:p-5" role="presentation" x-on:click.self="$wire.closeCreate()">
            <section role="dialog" aria-modal="true" aria-labelledby="create-story-title" class="max-h-[92dvh] w-full max-w-3xl overflow-y-auto rounded-t-3xl border border-line bg-surface p-5 shadow-lift sm:rounded-3xl sm:p-7">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary-soft text-primary"><flux:icon.megaphone class="size-5" /></span>
                        <div>
                            <h2 id="create-story-title" class="text-lg font-extrabold tracking-tight text-txt">{{ __('Create a store story') }}</h2>
                            <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('Add an image or a caption. Your story will be visible to customers for 24 hours.') }}</p>
                        </div>
                    </div>
                    <button type="button" wire:click="closeCreate" aria-label="{{ __('Close') }}" class="grid size-9 shrink-0 place-items-center rounded-xl text-muted transition hover:bg-surface-2 hover:text-txt">
                        <flux:icon.x-mark class="size-5" />
                    </button>
                </div>

                <form wire:submit="publishStory" class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_13rem]">
                    <div class="space-y-4">
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-bold text-txt">{{ __('Caption') }}</span>
                            <textarea wire:model="caption" rows="4" maxlength="500" placeholder="{{ __('Share news, a limited-time offer, or something new at your store...') }}" class="min-h-28 w-full resize-y rounded-xl border border-line bg-surface px-3.5 py-3 text-sm text-txt outline-none transition placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20"></textarea>
                            <span class="mt-1 block text-[10px] text-muted">{{ __('Up to 500 characters. A caption or image is required.') }}</span>
                            @error('caption') <span class="mt-1 block text-xs font-semibold text-danger">{{ $message }}</span> @enderror
                        </label>

                        <label class="block">
                            <span class="mb-1.5 block text-xs font-bold text-txt">{{ __('Story image') }}</span>
                            <input type="file" wire:model="image" accept="image/jpeg,image/png,image/webp" class="block w-full rounded-xl border border-line bg-surface px-3 py-2.5 text-xs text-muted file:mr-3 file:rounded-lg file:border-0 file:bg-primary-soft file:px-3 file:py-2 file:text-xs file:font-bold file:text-primary">
                            <span class="mt-1 block text-[10px] text-muted">{{ __('JPG, PNG, or WebP · up to 5 MB') }}</span>
                            @error('image') <span class="mt-1 block text-xs font-semibold text-danger">{{ $message }}</span> @enderror
                        </label>

                        <label class="block">
                            <span class="mb-1.5 block text-xs font-bold text-txt">{{ __('Background style') }}</span>
                            <select wire:model="background" class="h-11 w-full rounded-xl border border-line bg-surface px-3 text-xs font-bold text-txt outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20">
                                @foreach ($backgrounds as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('background') <span class="mt-1 block text-xs font-semibold text-danger">{{ $message }}</span> @enderror
                        </label>

                        <p class="rounded-xl border border-info/20 bg-info-soft px-3.5 py-3 text-xs leading-relaxed text-info-ink">
                            {{ __('Stories are added to the same seller story carousel customers already use, and automatically expire after 24 hours.') }}
                        </p>
                        @error('story') <p class="rounded-xl border border-danger/20 bg-danger-soft px-3.5 py-3 text-xs leading-relaxed text-danger-ink">{{ $message }}</p> @enderror
                    </div>

                    <aside class="flex flex-col items-center gap-3">
                        <p class="self-start text-xs font-bold text-txt">{{ __('Preview') }}</p>
                        <div class="relative aspect-[9/16] w-full max-w-[13rem] overflow-hidden rounded-2xl shadow-soft ring-1 ring-line" style="background: {{ $selectedBackground }}">
                            @if ($image)
                                <img src="{{ $image->temporaryUrl() }}" alt="{{ __('Story image preview') }}" class="absolute inset-0 size-full object-contain">
                            @endif
                            <div class="pointer-events-none absolute inset-0 bg-gradient-to-b from-black/50 via-transparent to-black/80"></div>
                            <div class="absolute inset-x-0 top-0 p-3">
                                <div class="mb-2 h-1 rounded-full bg-white"></div>
                                <p class="text-[10px] font-extrabold text-white">{{ $profile->store_name }}</p>
                            </div>
                            <p class="absolute inset-x-0 bottom-0 p-3 text-xs font-semibold leading-relaxed text-white drop-shadow">
                                {{ filled($caption) ? $caption : __('Your story caption will appear here.') }}
                            </p>
                        </div>
                        <p class="text-center text-[10px] leading-relaxed text-muted">{{ __('Preview follows the customer story format.') }}</p>
                    </aside>

                    <div class="flex flex-wrap justify-end gap-2 border-t border-line pt-4 lg:col-span-2">
                        <button type="button" wire:click="closeCreate" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-line bg-surface px-4 text-xs font-extrabold text-txt transition hover:bg-surface-2">
                            {{ __('Cancel') }}
                        </button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="publishStory,image" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl bg-primary px-4 text-xs font-extrabold text-primary-foreground transition hover:bg-primary-hover disabled:cursor-wait disabled:opacity-60">
                            <span wire:loading.remove wire:target="publishStory"><flux:icon.paper-airplane class="size-4" /> {{ __('Publish story') }}</span>
                            <span wire:loading wire:target="publishStory">{{ __('Publishing...') }}</span>
                        </button>
                    </div>
                </form>
            </section>
        </div>
    @endif
</div>
