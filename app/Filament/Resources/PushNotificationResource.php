<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PushNotificationResource\Pages;
use App\Models\Post;
use App\Models\PushNotification;
use App\Services\PushService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PushNotificationResource extends Resource
{
    use \App\Filament\Concerns\TranslatesLabels;

    protected static ?string $model = PushNotification::class;

    protected static ?string $navigationIcon = 'heroicon-o-bell-alert';

    protected static ?string $navigationGroup = 'Engagement';

    protected static ?string $navigationLabel = 'Push notifications';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Placeholder::make('status_info')->hiddenLabel()->columnSpanFull()
                ->content(fn () => app(PushService::class)->isConfigured() ? 'OneSignal is configured.' : '⚠ OneSignal is not configured. Set ONESIGNAL_APP_ID and ONESIGNAL_REST_API_KEY in .env.'),
            Forms\Components\Select::make('post_id')->label('Story (optional)')->searchable()->live()
                ->getSearchResultsUsing(fn (string $search) => Post::published()->where('title_bn', 'like', "%{$search}%")->latest('published_at')->limit(20)->pluck('title_bn', 'id'))
                ->getOptionLabelUsing(fn ($value) => Post::find($value)?->title_bn)
                ->afterStateUpdated(function (Set $set, $state) {
                    if ($post = Post::find($state)) {
                        $set('message', $post->title_bn);
                        $set('url', $post->url('bn'));
                    }
                })->columnSpanFull(),
            Forms\Components\TextInput::make('title')->required()->default('ব্রেকিং নিউজ')->maxLength(60),
            Forms\Components\TextInput::make('url')->url(),
            Forms\Components\Textarea::make('message')->required()->maxLength(200)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->columns([
            Tables\Columns\TextColumn::make('title')->weight('semibold'),
            Tables\Columns\TextColumn::make('message')->limit(60),
            Tables\Columns\TextColumn::make('status')->badge()->color(fn ($state) => ['sent' => 'success', 'failed' => 'danger'][$state] ?? 'gray'),
            Tables\Columns\TextColumn::make('sent_at')->formatStateUsing(fn ($state) => \App\Support\Bangla::short($state))->placeholder('—'),
            Tables\Columns\TextColumn::make('user.name')->label('By'),
        ])->actions([
            Tables\Actions\Action::make('send')->icon('heroicon-o-paper-airplane')->color('success')->requiresConfirmation()
                ->visible(fn (PushNotification $r) => $r->status !== 'sent' && auth()->user()->can('send_push_notification'))
                ->action(function (PushNotification $r) {
                    $ok = app(PushService::class)->send($r);
                    Notification::make()->{$ok ? 'success' : 'danger'}()->title($ok ? 'Notification sent' : 'Sending failed')->body($ok ? null : $r->response)->send();
                }),
            Tables\Actions\EditAction::make()->visible(fn (PushNotification $r) => $r->status !== 'sent'),
            Tables\Actions\DeleteAction::make(),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManagePushNotifications::route('/')];
    }
}
