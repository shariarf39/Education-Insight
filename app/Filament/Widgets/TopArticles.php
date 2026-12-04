<?php

namespace App\Filament\Widgets;

use App\Models\Post;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Facades\DB;

class TopArticles extends BaseWidget
{
    public function getTableHeading(): ?string
    {
        return __('Top articles (last 7 days)');
    }

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 2];

    public function table(Table $table): Table
    {
        $weekViews = DB::table('post_views')->where('date', '>=', today()->subDays(6))
            ->groupBy('post_id')->selectRaw('post_id, SUM(views) as week_views');

        return $table
            ->query(Post::query()->joinSub($weekViews, 'wv', 'wv.post_id', '=', 'posts.id')
                ->select('posts.*', 'wv.week_views')->with('primaryCategory')->orderByDesc('wv.week_views'))
            ->paginated([5, 10])
            ->columns([
                Tables\Columns\TextColumn::make('title_bn')->label('Headline')->limit(70)->weight('semibold')
                    ->url(fn (Post $r) => $r->url('bn'), true),
                Tables\Columns\TextColumn::make('primaryCategory.name_bn')->label('Category')->badge()->color('gray'),
                Tables\Columns\TextColumn::make('week_views')->label('Views')->numeric(),
            ]);
    }
}
