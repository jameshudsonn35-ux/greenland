@props(['value', 'label' => 'Copy', 'primary' => false])

<button type="button"
        {{ $attributes->class([
            'inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border px-4 text-sm font-bold shadow-sm transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary disabled:cursor-not-allowed disabled:opacity-50',
            'border-primary bg-primary text-primary-foreground hover:bg-primary-hover' => $primary,
            'border-line bg-surface text-txt hover:border-primary hover:bg-surface-2' => ! $primary,
        ]) }}
        x-data="{ done: false }"
        x-on:click="navigator.clipboard.writeText(@js((string) $value)).then(() => { done = true; setTimeout(() => done = false, 1600); }).catch(() => {})">
    <span x-show="! done"><flux:icon.clipboard-document variant="outline" class="size-4" /></span>
    <span x-show="done" x-cloak><flux:icon.check variant="outline" class="size-4" /></span>
    <span x-text="done ? 'Copied' : @js($label)">{{ $label }}</span>
    <span class="sr-only" aria-live="polite" x-text="done ? 'Copied to clipboard' : ''"></span>
</button>