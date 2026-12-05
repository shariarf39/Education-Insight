<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BlockedIpResource\Pages;
use App\Models\BlockedIp;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class BlockedIpResource extends Resource
{
    use \App\Filament\Concerns\TranslatesLabels;

    protected static ?string $model = BlockedIp::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-exclamation';

    protected static ?string $navigationGroup = 'News';

    protected static ?string $navigationLabel = 'Blocked IPs';

    protected static ?int $navigationSort = 5;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('ip')->label('IP address')->required()->ip()->unique(ignoreRecord: true),
            Forms\Components\TextInput::make('reason'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('ip')->searchable(),
            Tables\Columns\TextColumn::make('reason'),
            Tables\Columns\TextColumn::make('created_at')->formatStateUsing(fn ($state) => \App\Support\Bangla::ago($state)),
        ])->actions([Tables\Actions\DeleteAction::make()->label('Unblock')]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageBlockedIps::route('/')];
    }
}
