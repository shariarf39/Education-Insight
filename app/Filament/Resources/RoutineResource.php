<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\EducationFields;
use App\Filament\Resources\RoutineResource\Pages;
use App\Models\Routine;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class RoutineResource extends Resource
{
    use \App\Filament\Concerns\TranslatesLabels;

    use EducationFields;

    protected static ?string $model = Routine::class;

    protected static ?string $navigationIcon = 'heroicon-o-table-cells';

    protected static ?string $navigationGroup = 'Education';

    protected static ?string $navigationLabel = 'Routines';

    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form->schema([
            ...self::titleFields(),
            Forms\Components\Select::make('routine_type')->options(['exam' => 'Exam routine', 'class' => 'Class routine'])->required()->default('exam'),
            Forms\Components\TextInput::make('exam')->placeholder('SSC / HSC / Class 9 …'),
            Forms\Components\TextInput::make('year')->numeric()->default(now()->year),
            Forms\Components\DatePicker::make('published_date')->default(today())->native(false),
            Forms\Components\Toggle::make('is_active')->default(true)->inline(false),
            self::pdfField('file')->required()->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('published_date', 'desc')->columns([
            Tables\Columns\TextColumn::make('title_bn')->label('Title')->searchable()->weight('semibold'),
            Tables\Columns\TextColumn::make('routine_type')->badge(),
            Tables\Columns\TextColumn::make('exam'),
            Tables\Columns\TextColumn::make('published_date')->formatStateUsing(fn ($state) => \App\Support\Bangla::shortDate($state))->sortable(),
            Tables\Columns\ToggleColumn::make('is_active'),
        ])->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()])
            ->bulkActions([Tables\Actions\DeleteBulkAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageRoutines::route('/')];
    }
}
