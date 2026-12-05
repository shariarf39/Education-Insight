<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CalendarEventResource\Pages;
use App\Models\CalendarEvent;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CalendarEventResource extends Resource
{
    use \App\Filament\Concerns\TranslatesLabels;

    protected static ?string $model = CalendarEvent::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'Education';

    protected static ?string $navigationLabel = 'Education calendar';

    protected static ?int $navigationSort = 5;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('title_bn')->label('Title (Bangla)')->required()->columnSpanFull(),
            Forms\Components\TextInput::make('title_en')->label('Title (English)')->columnSpanFull(),
            Forms\Components\Select::make('event_type')->options(CalendarEvent::TYPES)->required()->default('exam'),
            Forms\Components\TextInput::make('link')->url(),
            Forms\Components\DatePicker::make('starts_on')->required()->native(false),
            Forms\Components\DatePicker::make('ends_on')->native(false)->afterOrEqual('starts_on'),
            Forms\Components\Textarea::make('description')->columnSpanFull(),
            Forms\Components\Toggle::make('is_active')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('starts_on')->columns([
            Tables\Columns\TextColumn::make('starts_on')->formatStateUsing(fn ($state) => \App\Support\Bangla::shortDate($state))->sortable(),
            Tables\Columns\TextColumn::make('title_bn')->label('Event')->searchable()->weight('semibold'),
            Tables\Columns\TextColumn::make('event_type')->badge()->formatStateUsing(fn ($state) => CalendarEvent::TYPES[$state] ?? $state),
            Tables\Columns\TextColumn::make('ends_on')->formatStateUsing(fn ($state) => \App\Support\Bangla::shortDate($state)),
            Tables\Columns\ToggleColumn::make('is_active'),
        ])->filters([
            Tables\Filters\SelectFilter::make('event_type')->options(CalendarEvent::TYPES),
            Tables\Filters\Filter::make('upcoming')->query(fn ($query) => $query->where('starts_on', '>=', today()))->default(),
        ])->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()])
            ->bulkActions([Tables\Actions\DeleteBulkAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageCalendarEvents::route('/')];
    }
}
