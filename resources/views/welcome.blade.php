<x-layouts::public :title="$meta['title'] ?? null" :description="$meta['description'] ?? null">
    <x-cms.page-sections :page="$page" template="home" />
</x-layouts::public>