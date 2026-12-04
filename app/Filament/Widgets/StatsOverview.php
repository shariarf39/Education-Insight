<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\CommentResource;
use App\Filament\Resources\PostResource;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Subscriber;
use App\Support\Bangla;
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
        $n = fn ($v) => Bangla::number(is_numeric($v) ? number_format($v) : $v);
        $today = Post::published()->whereDate('published_at', today())->count();
        $yesterday = Post::published()->whereDate('published_at', today()->subDay())->count();
        $viewsToday = (int) DB::table('post_views')->where('date', today()->toDateString())->sum('views');
        $viewsTrend = DB::table('post_views')->where('date', '>=', today()->subDays(6))->groupBy('date')->orderBy('date')->selectRaw('SUM(views) v')->pluck('v')->map(fn ($value) => (int) $value)->all();
        $postTrend = Post::published()->where('published_at', '>=', today()->subDays(6))
            ->selectRaw('DATE(published_at) d, COUNT(*) c')->groupBy('d')->orderBy('d')->pluck('c')->all();
        $diff = $today - $yesterday;

        return [
            Stat::make(__("Today's posts"), $n($today))
                ->description(($diff >= 0 ? '+' : '−').$n(abs($diff)).' '.__('vs yesterday'))
                ->descriptionIcon($diff >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->chart($postTrend)->color($diff >= 0 ? 'success' : 'danger')
                ->url(PostResource::getUrl('index', ['activeTab' => 'published'])),
            Stat::make(__('Pending approval'), $n(Post::where('status', Post::STATUS_PENDING)->count()))
                ->description($n(Post::where('status', Post::STATUS_SCHEDULED)->count()).' '.__('scheduled'))
                ->descriptionIcon('heroicon-m-clock')->color('warning')
                ->url(PostResource::getUrl('index', ['activeTab' => 'pending'])),
            Stat::make(__('Views today'), $n($viewsToday))
                ->description(__('Flushed from cache every 5 minutes'))->descriptionIcon('heroicon-m-eye')
                ->chart($viewsTrend)->color('info'),
            Stat::make(__('Comments to moderate'), $n(Comment::where('status', 'pending')->count()))
                ->description($n(Subscriber::where('is_active', true)->count()).' '.__('newsletter subscribers'))
                ->descriptionIcon('heroicon-m-envelope')->color('danger')
                ->url(CommentResource::getUrl()),
        ];
    }
}
