<?php

namespace App\Filament\Resources\NoticeResource\Pages;

use App\Filament\Resources\NoticeResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageNotices extends ManageRecords
{
    use \App\Filament\Concerns\HasPageDescription;

    protected static string $resource = NoticeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->slideOver()->modalWidth('4xl'),
        ];
    }
}
