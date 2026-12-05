<?php

namespace App\Filament\Resources\PostResource\RelationManagers;

use App\Models\Post;
use App\Models\PostRevision;
use App\Services\PostService;
use App\Support\TextDiff;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class RevisionsRelationManager extends RelationManager
{
    protected static string $relationship = 'revisions';

    protected static ?string $title = 'Revision history';

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return __('Revision history');
    }

    protected static ?string $icon = 'heroicon-o-clock';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->label('When')->formatStateUsing(fn ($state) => \App\Support\Bangla::short($state)),
                Tables\Columns\TextColumn::make('user.name')->label('By'),
                Tables\Columns\TextColumn::make('note')->badge()->color(fn (PostRevision $r) => $r->is_autosave ? 'warning' : 'gray'),
                Tables\Columns\TextColumn::make('data.title_bn')->label('Headline')->limit(60),
            ])
            ->actions([
                Tables\Actions\Action::make('compare')->icon('heroicon-o-arrows-right-left')->modalWidth('5xl')
                    ->modalSubmitAction(false)->modalCancelActionLabel('Close')
                    ->modalHeading(__('Compare with current version'))
                    ->modalContent(fn (PostRevision $record) => new HtmlString($this->diffHtml($record, $this->getOwnerRecord()))),
                Tables\Actions\Action::make('restore')->icon('heroicon-o-arrow-uturn-left')->color('warning')->requiresConfirmation()
                    ->modalDescription(__('The current version will be saved as a revision first.'))
                    ->visible(fn () => auth()->user()->can('update', $this->getOwnerRecord()))
                    ->action(function (PostRevision $record) {
                        app(PostService::class)->restore($this->getOwnerRecord(), $record);
                        Notification::make()->success()->title(__('Revision restored'))->send();
                        $this->redirect(request()->header('Referer'));
                    }),
            ]);
    }

    protected function diffHtml(PostRevision $revision, Post $post): string
    {
        $labels = ['title_bn' => 'Headline', 'shoulder_bn' => 'Shoulder', 'excerpt_bn' => 'Excerpt', 'body_bn' => 'Body', 'title_en' => 'English headline', 'body_en' => 'English body', 'seo_title' => 'SEO title', 'seo_description' => 'SEO description', 'slug' => 'Slug'];
        $html = '';
        foreach ($labels as $field => $label) {
            $old = $revision->data[$field] ?? null;
            $new = $post->{$field};
            if ((string) $old === (string) $new) {
                continue;
            }
            $html .= '<div style="margin-bottom:1.25rem"><h3 style="font-weight:700;margin-bottom:.35rem">'.e($label).'</h3>'
                .'<div style="line-height:1.9;font-size:15px;padding:.75rem;border:1px solid rgba(100,116,139,.3);border-radius:.5rem">'.TextDiff::html($old, $new).'</div></div>';
        }

        return $html ?: '<p>No differences from the current version.</p>';
    }
}
