<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RoleResource\Pages;
use App\Support\Permissions;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/** Roles with an editable permission matrix. */
class RoleResource extends Resource
{
    use \App\Filament\Concerns\TranslatesLabels;

    protected static ?string $model = Role::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationGroup = 'Users';

    protected static ?string $navigationLabel = 'Roles & permissions';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        $sections = [];
        foreach (Permissions::resources() as $resource => $actions) {
            $sections[] = Forms\Components\CheckboxList::make('perm_'.$resource)
                ->label(Str::headline($resource))
                ->options(collect($actions)->mapWithKeys(fn ($a) => ["{$a}_{$resource}" => Str::headline($a)])->all())
                ->columns(2)->bulkToggleable()->gridDirection('row')
                ->afterStateHydrated(fn ($component, ?Role $record) => $component->state($record ? $record->permissions->pluck('name')->filter(fn ($p) => Str::endsWith($p, "_{$resource}") && in_array(Str::beforeLast($p, "_{$resource}"), $actions, true))->values()->all() : []))
                ->dehydrated(false);
        }
        $sections[] = Forms\Components\CheckboxList::make('perm_extra')->label('Tools & pages')
            ->options(collect(Permissions::EXTRA)->mapWithKeys(fn ($p) => [$p => Str::headline($p)])->all())->columns(2)->bulkToggleable()
            ->afterStateHydrated(fn ($component, ?Role $record) => $component->state($record ? $record->permissions->pluck('name')->intersect(Permissions::EXTRA)->values()->all() : []))
            ->dehydrated(false);

        return $form->schema([
            Forms\Components\TextInput::make('name')->required()->unique(ignoreRecord: true)
                ->disabled(fn (?Role $record) => $record?->name === 'Super Admin'),
            Forms\Components\Section::make(__('Permission matrix'))->icon('heroicon-o-shield-check')->description(__('Super Admin always has every permission.'))
                ->schema($sections)->columns(3),
        ]);
    }

    /** Collect the checkbox state from the form into a flat list of permission names. */
    public static function collectPermissions(array $data): array
    {
        return collect($data)->filter(fn ($v, $k) => Str::startsWith($k, 'perm_'))->flatten()->filter()->values()->all();
    }

    public static function syncPermissions(Role $role, array $names): void
    {
        $existing = Permission::whereIn('name', $names)->where('guard_name', 'web')->pluck('name')->all();
        $role->syncPermissions($existing);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('name')->weight('semibold'),
            Tables\Columns\TextColumn::make('permissions_count')->counts('permissions')->label('Permissions'),
            Tables\Columns\TextColumn::make('users_count')->counts('users')->label('Users'),
        ])->actions([
            Tables\Actions\EditAction::make(),
            Tables\Actions\DeleteAction::make()->hidden(fn (Role $r) => in_array($r->name, ['Super Admin', 'Admin'], true)),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRoles::route('/'),
            'create' => Pages\CreateRole::route('/create'),
            'edit' => Pages\EditRole::route('/{record}/edit'),
        ];
    }
}
