<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Password;

class UserResource extends Resource
{
    use \App\Filament\Concerns\TranslatesLabels;

    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'Users';

    protected static ?string $navigationLabel = 'Users & reporters';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make(__('Account'))->icon('heroicon-o-user-circle')->columns(2)->schema([
                Forms\Components\TextInput::make('name')->label('Name (Bangla)')->required(),
                Forms\Components\TextInput::make('name_en')->label('Name (English)'),
                Forms\Components\TextInput::make('email')->email()->required()->unique(ignoreRecord: true),
                Forms\Components\TextInput::make('phone')->tel(),
                Forms\Components\TextInput::make('password')->password()->revealable()
                    ->rule(Password::default())
                    ->required(fn (string $operation) => $operation === 'create')
                    ->dehydrated(fn ($state) => filled($state))
                    ->helperText(fn (string $operation) => $operation === 'edit' ? 'Leave blank to keep the current password.' : null),
                Forms\Components\Select::make('type')->options(['staff' => 'Staff (admin panel access)', 'reader' => 'Reader'])->default('staff')->required(),
                Forms\Components\Select::make('roles')->multiple()->preload()
                    ->relationship('roles', 'name', fn (Builder $query) => auth()->user()->hasRole('Super Admin') ? $query : $query->where('name', '!=', 'Super Admin'))
                    ->visible(fn () => auth()->user()->can('update_role')),
                Forms\Components\Toggle::make('is_active')->default(true)->inline(false),
            ]),
            Forms\Components\Section::make(__('Reporter profile'))->icon('heroicon-o-identification')->columns(2)->schema([
                Forms\Components\Toggle::make('is_reporter')->label('Show as reporter / writer (byline, profile page)')->columnSpanFull(),
                SpatieMediaLibraryFileUpload::make('avatar')->collection('avatar')->image()->avatar()->imageEditor()->circleCropper(),
                Forms\Components\Group::make([
                    Forms\Components\TextInput::make('designation')->placeholder('নিজস্ব প্রতিবেদক'),
                    Forms\Components\TextInput::make('slug')->helperText(__('Profile URL: /reporter/{slug}')),
                ]),
                Forms\Components\Textarea::make('bio')->rows(3)->columnSpanFull(),
                Forms\Components\KeyValue::make('social_links')->keyLabel('Network (facebook, twitter, linkedin)')->valueLabel('URL')->columnSpanFull(),
            ])->collapsible(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['roles', 'media']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\ImageColumn::make('avatar')->state(fn (User $r) => $r->avatarUrl())->circular()->label(''),
                Tables\Columns\TextColumn::make('name')->searchable(['name', 'name_en', 'email'])->weight('semibold')->description(fn (User $r) => $r->email),
                Tables\Columns\TextColumn::make('roles.name')->badge(),
                Tables\Columns\TextColumn::make('type')->badge()->color(fn ($state) => $state === 'staff' ? 'primary' : 'gray'),
                Tables\Columns\IconColumn::make('is_reporter')->boolean()->label('Reporter'),
                Tables\Columns\IconColumn::make('2fa')->label('2FA')->state(fn (User $r) => $r->hasTwoFactorEnabled())->boolean(),
                Tables\Columns\TextColumn::make('last_login_at')->formatStateUsing(fn ($state) => \App\Support\Bangla::ago($state))->sortable()->placeholder('Never'),
                Tables\Columns\ToggleColumn::make('is_active'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')->options(['staff' => 'Staff', 'reader' => 'Reader'])->default('staff'),
                Tables\Filters\SelectFilter::make('roles')->relationship('roles', 'name'),
                Tables\Filters\TernaryFilter::make('is_reporter'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('reset2fa')->label('Reset 2FA')->icon('heroicon-o-key')->color('warning')->requiresConfirmation()
                    ->visible(fn (User $r) => $r->hasTwoFactorEnabled() && auth()->user()->hasRole('Super Admin'))
                    ->action(function (User $r) {
                        $r->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null])->save();
                        Notification::make()->success()->title(__('2FA reset'))->send();
                    }),
                Tables\Actions\DeleteAction::make()->hidden(fn (User $r) => $r->id === auth()->id()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
