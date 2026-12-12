@php
    $storeTitle = trim((string) $merchant->store_name) ?: (trim((string) $merchant->user?->name) ?: __('Seller'));
@endphp

<x-marketplace.shell :title="$storeTitle">
    <livewire:marketplace.storefront :merchant="$merchant" />
</x-marketplace.shell>
