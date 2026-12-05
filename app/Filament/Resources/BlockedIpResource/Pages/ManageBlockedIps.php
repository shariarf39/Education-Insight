<?php

namespace App\Filament\Resources\BlockedIpResource\Pages;

use App\Filament\Resources\BlockedIpResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageBlockedIps extends ManageRecords
{
    use \App\Filament\Concerns\HasPageDescription;

    protected static string $resource = BlockedIpResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
