<?php

namespace App\Filament\Resources\PostResource\Pages;

use App\Filament\Resources\PostResource;
use App\Filament\Resources\PostResource\Widgets\PostsOverview;
use App\Models\Post;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListPosts extends ListRecords
{
    use \App\Filament\Concerns\HasPageDescription;

    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->label('Write news')->icon('heroicon-o-pencil-square')];
    }

    protected function getHeaderWidgets(): array
    {
        return [PostsOverview::class];
    }

    public function getTabs(): array
    {
        $icons = [
            Post::STATUS_DRAFT => ['heroicon-m-pencil', 'gray'],
            Post::STATUS_PENDING => ['heroicon-m-clock', 'warning'],
            Post::STATUS_APPROVED => ['heroicon-m-check', 'info'],
            Post::STATUS_SCHEDULED => ['heroicon-m-calendar-days', 'info'],
            Post::STATUS_PUBLISHED => ['heroicon-m-globe-alt', 'success'],
            Post::STATUS_ARCHIVED => ['heroicon-m-archive-box', 'gray'],
        ];
        $counts = PostResource::getEloquentQuery()->withoutEagerLoads()->whereNull('deleted_at')
            ->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');

        $tabs = ['all' => Tab::make(__('All'))->icon('heroicon-m-squares-2x2')];
        foreach ($icons as $status => [$icon, $color]) {
            $tabs[$status] = Tab::make(__(Post::STATUSES[$status]))
                ->icon($icon)
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status)->whereNull('deleted_at'))
                ->badge(($counts[$status] ?? 0) ? \App\Support\Bangla::number($counts[$status]) : null)
                ->badgeColor($color);
        }
        $tabs['trash'] = Tab::make(__('Trash'))->icon('heroicon-m-trash')->modifyQueryUsing(fn (Builder $query) => $query->onlyTrashed());

        return $tabs;
    }
}
