<x-layouts::app.header :title="$title ?? null">
    {{ $slot }}
    <x-ui.toaster />
</x-layouts::app.header>
