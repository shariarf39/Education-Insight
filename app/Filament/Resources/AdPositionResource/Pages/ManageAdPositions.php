<?php

namespace App\Filament\Resources\AdPositionResource\Pages;

use App\Filament\Resources\AdPositionResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageAdPositions extends ManageRecords
{
    use \App\Filament\Concerns\HasPageDescription;

    protected static string $resource = AdPositionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
