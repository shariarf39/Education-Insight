<?php

namespace App\Filament\Resources\BreakingNewsResource\Pages;

use App\Filament\Resources\BreakingNewsResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageBreakingNews extends ManageRecords
{
    use \App\Filament\Concerns\HasPageDescription;

    protected static string $resource = BreakingNewsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
