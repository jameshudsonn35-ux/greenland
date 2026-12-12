@props(['category', 'active' => false])

<button
    type="button"
    wire:click="selectCategory('{{ $category->slug }}')"
    aria-current="{{ $active ? 'page' : 'false' }}"
    @class([
        'relative isolate flex h-28 w-44 shrink-0 flex-col justify-end overflow-hidden rounded-2xl border p-3 text-left',
        'border-primary ring-2 ring-primary/40' => $active,
        'border-line hover:border-primary' => ! $active,
    ])
>
    @if ($category->imageUrl)
        <img src="{{ $category->imageUrl }}" alt="" loading="lazy" decoding="async" class="absolute inset-0 -z-10 size-full object-cover">
    @else
        <span class="absolute inset-0 -z-10 bg-brand" aria-hidden="true"></span>
    @endif
    <span class="absolute inset-0 -z-10 bg-linear-to-t from-black/75 via-black/25 to-transparent" aria-hidden="true"></span>

    <span class="line-clamp-2 text-sm font-extrabold leading-tight text-white">{{ $category->name }}</span>
    <span class="text-[0.7rem] font-semibold text-white/75">{{ trans_choice(':count listing|:count listings', $category->count, ['count' => $category->count]) }}</span>
</button>