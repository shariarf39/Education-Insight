<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\EducationFields;
use App\Filament\Resources\ResultResource\Pages;
use App\Models\Result;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ResultResource extends Resource
{
    use \App\Filament\Concerns\TranslatesLabels;

    use EducationFields;

    protected static ?string $model = Result::class;

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $navigationGroup = 'Education';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'title_bn';

    public static function form(Form $form): Form
    {
        return $form->schema([
            ...self::titleFields(),
            Forms\Components\Select::make('exam')->options(Result::EXAMS)->required(),
            Forms\Components\TextInput::make('year')->numeric()->default(now()->year),
            Forms\Components\DatePicker::make('result_date')->default(today())->native(false),
            Forms\Components\TextInput::make('pass_rate')->numeric()->suffix('%')->maxValue(100),
            Forms\Components\TextInput::make('gpa5_count')->label('GPA-5 count')->numeric(),
            Forms\Components\TextInput::make('official_link')->label('Official result link')->url(),
            Forms\Components\Toggle::make('is_active')->default(true)->inline(false),
            self::pdfField()->columnSpanFull(),
            self::bodyField(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('result_date', 'desc')->columns([
            Tables\Columns\TextColumn::make('title_bn')->label('Title')->searchable()->limit(60)->weight('semibold'),
            Tables\Columns\TextColumn::make('exam')->badge()->formatStateUsing(fn ($state) => Result::EXAMS[$state] ?? $state),
            Tables\Columns\TextColumn::make('year'),
            Tables\Columns\TextColumn::make('pass_rate')->suffix('%'),
            Tables\Columns\TextColumn::make('result_date')->formatStateUsing(fn ($state) => \App\Support\Bangla::shortDate($state))->sortable(),
            Tables\Columns\ToggleColumn::make('is_active'),
        ])->filters([Tables\Filters\SelectFilter::make('exam')->options(Result::EXAMS)])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()])
            ->bulkActions([Tables\Actions\DeleteBulkAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageResults::route('/')];
    }
}
