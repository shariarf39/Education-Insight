<?php

namespace App\Filament\Resources\RoleResource\Pages;

use App\Filament\Resources\RoleResource;
use Filament\Resources\Pages\CreateRecord;

class CreateRole extends CreateRecord
{
    protected static string $resource = RoleResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return ['name' => $data['name'], 'guard_name' => 'web'];
    }

    protected function afterCreate(): void
    {
        RoleResource::syncPermissions($this->record, RoleResource::collectPermissions($this->form->getRawState()));
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
