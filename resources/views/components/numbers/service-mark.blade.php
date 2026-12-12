@props(['code', 'color' => '#64748b', 'flag' => null])

<span {{ $attributes->class('relative grid size-11 shrink-0 place-items-center rounded-2xl text-xs font-extrabold text-white shadow-sm') }} style="background-color: {{ $color }}" aria-hidden="true">
    {{ $code }}
    @if ($flag)
        <i class="absolute -bottom-1.5 -right-1.5 grid size-5 place-items-center rounded-full border border-line bg-surface text-[11px] not-italic shadow-sm">{{ $flag }}</i>
    @endif
</span>