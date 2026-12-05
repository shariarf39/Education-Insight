<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CommentResource\Pages;
use App\Models\BlockedIp;
use App\Models\Comment;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class CommentResource extends Resource
{
    use \App\Filament\Concerns\TranslatesLabels;

    protected static ?string $model = Comment::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-ellipsis';

    protected static ?string $navigationGroup = 'News';

    protected static ?int $navigationSort = 4;

    public static function getNavigationBadge(): ?string
    {
        $n = Comment::where('status', 'pending')->count();

        return $n ? (string) $n : null;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->required(),
            Forms\Components\TextInput::make('email')->email(),
            Forms\Components\Textarea::make('body')->required()->rows(4)->columnSpanFull(),
            Forms\Components\Select::make('status')->options(Comment::STATUSES)->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('post:id,title_bn,slug,primary_category_id'))
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable()->description(fn (Comment $r) => $r->email),
                Tables\Columns\TextColumn::make('body')->limit(90)->wrap()->searchable(),
                Tables\Columns\TextColumn::make('post.title_bn')->label('On')->limit(40)->url(fn (Comment $r) => $r->post?->url('bn'), true),
                Tables\Columns\TextColumn::make('status')->badge()->color(fn ($state) => ['approved' => 'success', 'pending' => 'warning', 'spam' => 'danger'][$state] ?? 'gray'),
                Tables\Columns\TextColumn::make('ip')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')->formatStateUsing(fn ($state) => \App\Support\Bangla::ago($state))->sortable(),
            ])
            ->filters([Tables\Filters\SelectFilter::make('status')->options(Comment::STATUSES)->default('pending')])
            ->actions([
                Tables\Actions\Action::make('approve')->icon('heroicon-o-check')->color('success')->iconButton()
                    ->visible(fn (Comment $r) => $r->status !== 'approved')->action(fn (Comment $r) => $r->update(['status' => 'approved'])),
                Tables\Actions\Action::make('spam')->icon('heroicon-o-no-symbol')->color('danger')->iconButton()
                    ->visible(fn (Comment $r) => $r->status !== 'spam')->action(fn (Comment $r) => $r->update(['status' => 'spam'])),
                Tables\Actions\Action::make('block')->label('Block IP')->icon('heroicon-o-shield-exclamation')->color('danger')->requiresConfirmation()
                    ->visible(fn (Comment $r) => filled($r->ip))
                    ->action(function (Comment $r) {
                        BlockedIp::firstOrCreate(['ip' => $r->ip], ['reason' => 'Blocked from comment #'.$r->id]);
                        Comment::where('ip', $r->ip)->where('status', 'pending')->update(['status' => 'spam']);
                        Notification::make()->success()->title("IP {$r->ip} blocked")->send();
                    }),
                Tables\Actions\EditAction::make()->iconButton(),
                Tables\Actions\DeleteAction::make()->iconButton(),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('approve')->icon('heroicon-o-check')->color('success')->action(fn (Collection $r) => $r->each->update(['status' => 'approved']))->deselectRecordsAfterCompletion(),
                Tables\Actions\BulkAction::make('spam')->icon('heroicon-o-no-symbol')->color('danger')->action(fn (Collection $r) => $r->each->update(['status' => 'spam']))->deselectRecordsAfterCompletion(),
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageComments::route('/')];
    }
}
