<?php

namespace App\Filament\Resources\RoutineResource\Pages;

use App\Filament\Resources\RoutineResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageRoutines extends ManageRecords
{
    use \App\Filament\Concerns\HasPageDescription;

    protected static string $resource = RoutineResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
