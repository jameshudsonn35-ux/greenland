<x-layouts::public :title="$service['meta']['title']" :description="$service['meta']['description']">
    <x-cms.page-sections :page="$page" template="service-category" :content="['service' => $service]" />
</x-layouts::public>
