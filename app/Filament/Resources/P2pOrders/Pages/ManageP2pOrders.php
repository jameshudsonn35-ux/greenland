<?php

namespace App\Filament\Resources\P2pOrders\Pages;

use App\Filament\Resources\P2pOrders\P2pOrderResource;
use Filament\Resources\Pages\ManageRecords;

class ManageP2pOrders extends ManageRecords
{
    protected static string $resource = P2pOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
