<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\EducationFields;
use App\Filament\Resources\JobCircularResource\Pages;
use App\Models\JobCircular;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class JobCircularResource extends Resource
{
    use \App\Filament\Concerns\TranslatesLabels;

    use EducationFields;

    protected static ?string $model = JobCircular::class;

    protected static ?string $navigationIcon = 'heroicon-o-briefcase';

    protected static ?string $navigationGroup = 'Education';

    protected static ?string $navigationLabel = 'Job circulars';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'title_bn';

    public static function form(Form $form): Form
    {
        return $form->schema([
            ...self::titleFields(),
            Forms\Components\TextInput::make('organisation')->required(),
            Forms\Components\Select::make('job_type')->options(JobCircular::TYPES)->required()->default('govt'),
            Forms\Components\TextInput::make('vacancies')->numeric()->minValue(1),
            Forms\Components\DatePicker::make('application_start')->native(false),
            Forms\Components\DatePicker::make('deadline')->native(false)->helperText(__('Shown as a countdown badge on the site.')),
            Forms\Components\TextInput::make('official_link')->url(),
            Forms\Components\TextInput::make('apply_link')->url(),
            Forms\Components\Toggle::make('is_active')->default(true)->inline(false),
            self::pdfField()->columnSpanFull(),
            self::bodyField(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('deadline', 'asc')->columns([
            Tables\Columns\TextColumn::make('title_bn')->label('Title')->searchable()->limit(60)->weight('semibold')->description(fn (JobCircular $r) => $r->organisation),
            Tables\Columns\TextColumn::make('job_type')->badge()->formatStateUsing(fn ($state) => JobCircular::TYPES[$state] ?? $state),
            Tables\Columns\TextColumn::make('vacancies')->formatStateUsing(fn ($state) => \App\Support\Bangla::number($state)),
            Tables\Columns\TextColumn::make('deadline')->formatStateUsing(fn ($state) => \App\Support\Bangla::shortDate($state))->sortable()
                ->color(fn (JobCircular $r) => ($d = $r->daysLeft()) === null ? null : ($d < 0 ? 'gray' : ($d <= 3 ? 'danger' : 'success')))
                ->description(fn (JobCircular $r) => ($d = $r->daysLeft()) === null ? null : ($d < 0 ? __('Expired') : ($d === 0 ? __('Last day') : \App\Support\Bangla::number($d).' '.__('days left')))),
            Tables\Columns\ToggleColumn::make('is_active'),
        ])->filters([
            Tables\Filters\SelectFilter::make('job_type')->options(JobCircular::TYPES),
            Tables\Filters\Filter::make('open')->label('Open only')->query(fn ($query) => $query->open())->default(),
        ])->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()])
            ->bulkActions([Tables\Actions\DeleteBulkAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageJobCirculars::route('/')];
    }
}
