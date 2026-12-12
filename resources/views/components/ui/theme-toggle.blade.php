<button
    type="button"
    x-data
    x-on:click="$flux.dark = ! $flux.dark"
    {{ $attributes->class('grid size-10 place-items-center rounded-xl transition') }}
    aria-label="{{ __('Toggle dark mode') }}"
>
    <span x-show="$flux.dark" x-cloak><flux:icon.sun class="size-5" /></span>
    <span x-show="! $flux.dark" x-cloak><flux:icon.moon class="size-5" /></span>
</button>