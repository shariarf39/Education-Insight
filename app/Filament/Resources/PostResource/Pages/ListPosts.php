<?php

namespace App\Filament\Resources\PostResource\Pages;

use App\Filament\Resources\PostResource;
use App\Models\Post;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListPosts extends ListRecords
{
    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->label('Write news')->icon('heroicon-o-pencil-square')];
    }

    public function getTabs(): array
    {
        $tabs = ['all' => Tab::make(__('All'))];
        foreach ([Post::STATUS_DRAFT, Post::STATUS_PENDING, Post::STATUS_APPROVED, Post::STATUS_SCHEDULED, Post::STATUS_PUBLISHED, Post::STATUS_ARCHIVED] as $status) {
            $tabs[$status] = Tab::make(__(Post::STATUSES[$status]))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status)->whereNull('deleted_at'))
                ->badge(fn () => PostResource::getEloquentQuery()->where('status', $status)->whereNull('deleted_at')->count() ?: null);
        }
        $tabs['trash'] = Tab::make(__('Trash'))->icon('heroicon-o-trash')->modifyQueryUsing(fn (Builder $query) => $query->onlyTrashed());

        return $tabs;
    }
}
