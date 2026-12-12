<x-layouts::public :title="$meta['title'] ?? null" :description="$meta['description'] ?? null">
    <x-services-page.preview :page="$page" />
</x-layouts::public>
