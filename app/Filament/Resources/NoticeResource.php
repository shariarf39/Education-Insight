<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\EducationFields;
use App\Filament\Resources\NoticeResource\Pages;
use App\Models\Notice;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class NoticeResource extends Resource
{
    use \App\Filament\Concerns\TranslatesLabels;

    use EducationFields;

    protected static ?string $model = Notice::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationGroup = 'Education';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title_bn';

    public static function form(Form $form): Form
    {
        return $form->schema([
            ...self::titleFields(),
            Forms\Components\Select::make('notice_type')->options(Notice::TYPES)->required()->default('ministry'),
            Forms\Components\TextInput::make('organisation')->placeholder('শিক্ষা মন্ত্রণালয়'),
            Forms\Components\DatePicker::make('notice_date')->default(today())->native(false),
            Forms\Components\DatePicker::make('deadline')->native(false),
            Forms\Components\TextInput::make('official_link')->url(),
            Forms\Components\Toggle::make('is_active')->default(true)->inline(false),
            self::pdfField()->columnSpanFull(),
            self::bodyField(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('notice_date', 'desc')->columns([
            Tables\Columns\TextColumn::make('title_bn')->label('Title')->searchable()->limit(70)->weight('semibold'),
            Tables\Columns\TextColumn::make('notice_type')->badge()->formatStateUsing(fn ($state) => Notice::TYPES[$state] ?? $state),
            Tables\Columns\TextColumn::make('organisation')->toggleable(),
            Tables\Columns\TextColumn::make('notice_date')->formatStateUsing(fn ($state) => \App\Support\Bangla::shortDate($state))->sortable(),
            Tables\Columns\ToggleColumn::make('is_active'),
        ])->filters([Tables\Filters\SelectFilter::make('notice_type')->options(Notice::TYPES)])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()])
            ->bulkActions([Tables\Actions\DeleteBulkAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageNotices::route('/')];
    }
}
