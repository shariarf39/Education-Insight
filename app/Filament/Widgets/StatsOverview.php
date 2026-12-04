<?php

namespace App\Filament\Widgets;

use App\Models\Comment;
use App\Models\Post;
use App\Models\Subscriber;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class StatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $today = Post::published()->whereDate('published_at', today())->count();
        $yesterday = Post::published()->whereDate('published_at', today()->subDay())->count();
        $viewsToday = (int) DB::table('post_views')->where('date', today()->toDateString())->sum('views');
        $viewsTrend = DB::table('post_views')->where('date', '>=', today()->subDays(6))->groupBy('date')->orderBy('date')->selectRaw('SUM(views) v')->pluck('v')->map(fn ($value) => (int) $value)->all();
        $postTrend = Post::published()->where('published_at', '>=', today()->subDays(6))
            ->selectRaw('DATE(published_at) d, COUNT(*) c')->groupBy('d')->orderBy('d')->pluck('c')->all();

        return [
            Stat::make("Today's posts", $today)
                ->description(($today - $yesterday >= 0 ? '+' : '').($today - $yesterday).' vs yesterday')
                ->descriptionIcon($today >= $yesterday ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->chart($postTrend)->color('primary'),
            Stat::make('Pending approval', Post::where('status', Post::STATUS_PENDING)->count())
                ->description(Post::where('status', Post::STATUS_SCHEDULED)->count().' scheduled')
                ->color('warning')->url(\App\Filament\Resources\PostResource::getUrl('index', ['activeTab' => 'pending'])),
            Stat::make('Views today', number_format($viewsToday))->description('Flushed from cache every 5 minutes')->chart($viewsTrend)->color('success'),
            Stat::make('Comments to moderate', Comment::where('status', 'pending')->count())
                ->description(number_format(Subscriber::where('is_active', true)->count()).' newsletter subscribers')->color('danger'),
        ];
    }
}
