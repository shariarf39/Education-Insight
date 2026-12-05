<?php

namespace App\Filament\Resources\AdResource\Pages;

use App\Filament\Resources\AdResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageAds extends ManageRecords
{
    use \App\Filament\Concerns\HasPageDescription;

    protected static string $resource = AdResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->slideOver()->modalWidth('4xl'),
        ];
    }
}
