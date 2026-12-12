<?php

namespace App\Filament\Resources\WebsiteProjects\Pages;

use App\Filament\Resources\WebsiteProjects\WebsiteProjectResource;
use Filament\Resources\Pages\ManageRecords;

class ManageWebsiteProjects extends ManageRecords
{
    protected static string $resource = WebsiteProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
