<?php

namespace App\Filament\Resources\JobCircularResource\Pages;

use App\Filament\Resources\JobCircularResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageJobCirculars extends ManageRecords
{
    use \App\Filament\Concerns\HasPageDescription;

    protected static string $resource = JobCircularResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->slideOver()->modalWidth('4xl'),
        ];
    }
}
