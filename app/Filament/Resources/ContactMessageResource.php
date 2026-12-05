<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ContactMessageResource\Pages;
use App\Models\ContactMessage;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ContactMessageResource extends Resource
{
    use \App\Filament\Concerns\TranslatesLabels;

    protected static ?string $model = ContactMessage::class;

    protected static ?string $navigationIcon = 'heroicon-o-inbox';

    protected static ?string $navigationGroup = 'Engagement';

    protected static ?string $navigationLabel = 'Contact messages';

    protected static ?int $navigationSort = 4;

    public static function getNavigationBadge(): ?string
    {
        $n = ContactMessage::where('is_read', false)->count();

        return $n ? (string) $n : null;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\TextEntry::make('name'),
            Infolists\Components\TextEntry::make('email')->copyable(),
            Infolists\Components\TextEntry::make('phone'),
            Infolists\Components\TextEntry::make('subject'),
            Infolists\Components\TextEntry::make('message')->columnSpanFull()->prose(),
            Infolists\Components\TextEntry::make('created_at')->dateTime(),
            Infolists\Components\TextEntry::make('ip'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->columns([
            Tables\Columns\IconColumn::make('is_read')->boolean()->label('Read'),
            Tables\Columns\TextColumn::make('name')->searchable()->weight(fn (ContactMessage $r) => $r->is_read ? null : 'bold'),
            Tables\Columns\TextColumn::make('subject')->limit(50)->searchable(),
            Tables\Columns\TextColumn::make('email'),
            Tables\Columns\TextColumn::make('created_at')->formatStateUsing(fn ($state) => \App\Support\Bangla::ago($state))->sortable(),
        ])->actions([
            Tables\Actions\ViewAction::make()->after(fn (ContactMessage $r) => $r->update(['is_read' => true])),
            Tables\Actions\Action::make('reply')->icon('heroicon-o-envelope')->url(fn (ContactMessage $r) => 'mailto:'.$r->email.'?subject=Re: '.rawurlencode((string) $r->subject)),
            Tables\Actions\DeleteAction::make(),
        ])->bulkActions([Tables\Actions\DeleteBulkAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageContactMessages::route('/')];
    }
}
