<?php

namespace App\Filament\Resources\PushNotificationResource\Pages;

use App\Filament\Resources\PushNotificationResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManagePushNotifications extends ManageRecords
{
    use \App\Filament\Concerns\HasPageDescription;

    protected static string $resource = PushNotificationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->mutateFormDataUsing(fn (array $data) => [...$data, 'user_id' => auth()->id(), 'status' => 'draft']),
        ];
    }
}
