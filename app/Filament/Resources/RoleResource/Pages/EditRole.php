<?php

namespace App\Filament\Resources\RoleResource\Pages;

use App\Filament\Resources\RoleResource;
use Filament\Resources\Pages\EditRecord;

class EditRole extends EditRecord
{
    protected static string $resource = RoleResource::class;

    protected function afterSave(): void
    {
        RoleResource::syncPermissions($this->record, RoleResource::collectPermissions($this->form->getRawState()));
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
