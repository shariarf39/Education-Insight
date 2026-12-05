<?php

namespace App\Filament\Resources\PostResource\Widgets;

use App\Models\Post;
use App\Support\Bangla;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Compact status counters shown above the news list. */
class PostsOverview extends BaseWidget
{
    protected static ?string $pollingInterval = null;

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $n = fn (int $v) => Bangla::number(number_format($v));

        return [
            Stat::make(__('Published today'), $n(Post::published()->whereDate('published_at', today())->count()))
                ->description($n(Post::published()->where('published_at', '>=', now()->subDays(7))->count()).' '.__('this week'))
                ->descriptionIcon('heroicon-m-check-badge')->color('success'),
            Stat::make(__('Pending Review'), $n(Post::where('status', Post::STATUS_PENDING)->count()))
                ->description(__('waiting for an editor'))->descriptionIcon('heroicon-m-clock')->color('warning'),
            Stat::make(__('Scheduled'), $n(Post::where('status', Post::STATUS_SCHEDULED)->count()))
                ->description(__('will publish automatically'))->descriptionIcon('heroicon-m-calendar-days')->color('info'),
            Stat::make(__('Draft'), $n(Post::where('status', Post::STATUS_DRAFT)->count()))
                ->description(__('not yet submitted'))->descriptionIcon('heroicon-m-pencil')->color('gray'),
        ];
    }
}
