<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PollResource\Pages;
use App\Models\Poll;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class PollResource extends Resource
{
    use \App\Filament\Concerns\TranslatesLabels;

    protected static ?string $model = Poll::class;

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?string $navigationGroup = 'Engagement';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('question_bn')->label('Question (Bangla)')->required()->columnSpanFull(),
            Forms\Components\TextInput::make('question_en')->label('Question (English)')->columnSpanFull(),
            Forms\Components\DateTimePicker::make('starts_at')->native(false)->seconds(false)->helperText(__('Leave empty to start immediately.')),
            Forms\Components\DateTimePicker::make('ends_at')->native(false)->seconds(false)->after('starts_at')->helperText(__('Poll closes automatically.')),
            Forms\Components\Toggle::make('is_active')->default(true),
            Forms\Components\Toggle::make('is_closed')->label('Closed'),
            Forms\Components\Repeater::make('options')->relationship()->orderColumn('order')->schema([
                Forms\Components\TextInput::make('label_bn')->label('Option (Bangla)')->required(),
                Forms\Components\TextInput::make('label_en')->label('Option (English)'),
            ])->columns(2)->minItems(2)->maxItems(8)->defaultItems(3)->columnSpanFull()->reorderable(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('options'))
            ->columns([
                Tables\Columns\TextColumn::make('question_bn')->label('Question')->searchable()->weight('semibold')->wrap(),
                Tables\Columns\TextColumn::make('total_votes')->label('Votes')->numeric()->sortable(),
                Tables\Columns\TextColumn::make('ends_at')->formatStateUsing(fn ($state) => \App\Support\Bangla::short($state))->placeholder('Open-ended'),
                Tables\Columns\IconColumn::make('open')->state(fn (Poll $r) => $r->isOpen())->boolean(),
                Tables\Columns\ToggleColumn::make('is_active'),
            ])
            ->actions([
                Tables\Actions\Action::make('results')->icon('heroicon-o-chart-bar')->modalSubmitAction(false)
                    ->modalContent(fn (Poll $r) => new HtmlString($r->options->map(fn ($o) => sprintf(
                        '<div style="margin-bottom:.75rem"><div style="display:flex;justify-content:space-between"><span>%s</span><strong>%d (%d%%)</strong></div><div style="height:10px;background:#e2e8f0;border-radius:9px"><div style="height:10px;width:%d%%;background:#0B3C7D;border-radius:9px"></div></div></div>',
                        e($o->label_bn), $o->votes, $o->percent($r->total_votes), $o->percent($r->total_votes)
                    ))->implode('').'<p>Total votes: '.$r->total_votes.'</p>')),
                Tables\Actions\Action::make('close')->icon('heroicon-o-lock-closed')->visible(fn (Poll $r) => ! $r->is_closed)->requiresConfirmation()->action(fn (Poll $r) => $r->update(['is_closed' => true])),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManagePolls::route('/')];
    }
}
