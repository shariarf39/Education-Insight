<?php

namespace App\Filament\Resources\EpaperResource\Pages;

use App\Filament\Resources\EpaperResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageEpapers extends ManageRecords
{
    protected static string $resource = EpaperResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->slideOver()->modalWidth('4xl'),
        ];
    }
}
