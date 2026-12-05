<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SubscriberResource\Pages;
use App\Jobs\SendNewsletterDigest;
use App\Models\Subscriber;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubscriberResource extends Resource
{
    use \App\Filament\Concerns\TranslatesLabels;

    protected static ?string $model = Subscriber::class;

    protected static ?string $navigationIcon = 'heroicon-o-envelope';

    protected static ?string $navigationGroup = 'Engagement';

    protected static ?string $navigationLabel = 'Newsletter';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('email')->email()->required()->unique(ignoreRecord: true),
            Forms\Components\TextInput::make('name'),
            Forms\Components\Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->columns([
            Tables\Columns\TextColumn::make('email')->searchable()->copyable(),
            Tables\Columns\TextColumn::make('name')->searchable(),
            Tables\Columns\IconColumn::make('is_active')->boolean(),
            Tables\Columns\TextColumn::make('created_at')->label('Subscribed')->formatStateUsing(fn ($state) => \App\Support\Bangla::short($state))->sortable(),
        ])->filters([Tables\Filters\TernaryFilter::make('is_active')->default(true)])
            ->headerActions([
                Tables\Actions\Action::make('export')->label('Export CSV')->icon('heroicon-o-arrow-down-tray')
                    ->visible(fn () => auth()->user()->can('export_subscriber'))
                    ->action(fn (): StreamedResponse => response()->streamDownload(function () {
                        $out = fopen('php://output', 'w');
                        fputcsv($out, ['email', 'name', 'active', 'subscribed_at']);
                        Subscriber::orderBy('id')->chunk(1000, function ($rows) use ($out) {
                            foreach ($rows as $s) {
                                fputcsv($out, [$s->email, $s->name, $s->is_active ? 1 : 0, $s->created_at]);
                            }
                        });
                        fclose($out);
                    }, 'subscribers-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv'])),
                Tables\Actions\Action::make('digest')->label('Send digest now')->icon('heroicon-o-paper-airplane')->color('success')
                    ->visible(fn () => auth()->user()->can('send_digest_subscriber'))
                    ->form([
                        Forms\Components\TextInput::make('subject')->default('আজকের শিক্ষা সংবাদ — '.now()->format('d M Y'))->required(),
                        Forms\Components\Select::make('days')->label('Include stories from the last')->options([1 => '24 hours', 3 => '3 days', 7 => '7 days'])->default(1),
                        Forms\Components\TextInput::make('limit')->label('Number of stories')->numeric()->default(10),
                    ])
                    ->action(function (array $data) {
                        SendNewsletterDigest::dispatch($data['subject'], (int) $data['days'], (int) $data['limit']);
                        Notification::make()->success()->title(__('Digest queued'))->body(__('Emails are sent by the queue worker.'))->send();
                    }),
            ])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()])
            ->bulkActions([Tables\Actions\DeleteBulkAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageSubscribers::route('/')];
    }
}
