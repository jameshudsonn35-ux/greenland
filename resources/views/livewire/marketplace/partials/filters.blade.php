<div class="space-y-6">
    <div>
        <h3 class="mb-3 text-xs font-extrabold uppercase tracking-wider text-muted">{{ __('Category') }}</h3>
        <ul class="space-y-0.5">
            <li>
                <button type="button" wire:click="selectCategory(null)" @class(['flex w-full items-center justify-between rounded-xl px-3 py-2 text-sm font-bold', 'bg-primary-soft text-primary-ink' => $filters->category === null, 'hover:bg-surface-2' => $filters->category !== null])>
                    {{ __('All categories') }}
                </button>
            </li>
            @foreach ($tree as $node)
                <li>
                    <button type="button" wire:click="selectCategory('{{ $node->slug }}')" @class(['flex w-full items-center justify-between rounded-xl px-3 py-2 text-sm font-bold', 'bg-primary-soft text-primary-ink' => $filters->category === $node->slug, 'hover:bg-surface-2' => $filters->category !== $node->slug])>
                        <span class="truncate">{{ $node->name }}</span><span class="text-xs text-muted">{{ $node->count }}</span>
                    </button>
                    @if ($node->children !== [] && ($filters->category === $node->slug || collect($node->children)->contains(fn ($child) => $child->slug === $filters->category)))
                        <ul class="mb-1 ml-3 space-y-0.5 border-l border-line pl-2">
                            @foreach ($node->children as $child)
                                <li>
                                    <button type="button" wire:click="selectCategory('{{ $child->slug }}')" @class(['flex w-full items-center justify-between rounded-lg px-2.5 py-1.5 text-xs font-bold', 'bg-primary-soft text-primary-ink' => $filters->category === $child->slug, 'hover:bg-surface-2' => $filters->category !== $child->slug])>
                                        <span class="truncate">{{ $child->name }}</span><span class="text-muted">{{ $child->count }}</span>
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>

    <div class="space-y-3">
        <h3 class="text-xs font-extrabold uppercase tracking-wider text-muted">{{ __('Availability') }}</h3>
        <label class="flex cursor-pointer items-center gap-2.5 text-sm font-bold"><input type="checkbox" wire:model.live="instant" class="size-4 accent-primary"> {{ __('Instant delivery only') }}</label>
        <label class="flex cursor-pointer items-center gap-2.5 text-sm font-bold"><input type="checkbox" wire:model.live="inStock" class="size-4 accent-primary"> {{ __('In stock only') }}</label>
    </div>

    @if ($platforms !== [])
        <div>
            <label for="{{ $idPrefix }}-platform" class="mb-3 block text-xs font-extrabold uppercase tracking-wider text-muted">{{ __('Platform') }}</label>
            <select id="{{ $idPrefix }}-platform" wire:model.live="platform" class="h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm font-bold outline-none focus:border-primary">
                <option value="">{{ __('Any platform') }}</option>
                @foreach ($platforms as $name)
                    <option value="{{ $name }}" @selected($filters->platform === $name)>{{ $name }}</option>
                @endforeach
            </select>
        </div>
    @endif

    <div>
        <h3 class="mb-3 text-xs font-extrabold uppercase tracking-wider text-muted">{{ __('Price') }}</h3>
        <div class="grid grid-cols-2 gap-2">
            <input type="text" inputmode="decimal" wire:model.live.debounce.600ms="minPrice" placeholder="{{ __('Min') }}" aria-label="{{ __('Minimum price') }}" class="h-11 rounded-xl border border-line bg-surface px-3 text-sm font-bold outline-none focus:border-primary">
            <input type="text" inputmode="decimal" wire:model.live.debounce.600ms="maxPrice" placeholder="{{ __('Max') }}" aria-label="{{ __('Maximum price') }}" class="h-11 rounded-xl border border-line bg-surface px-3 text-sm font-bold outline-none focus:border-primary">
        </div>
    </div>
</div>
