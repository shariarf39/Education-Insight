<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class SectionViewsChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 1];

    protected static ?string $maxHeight = '280px';

    public function getHeading(): ?string
    {
        return __('Views by section (30 days)');
    }

    protected function getData(): array
    {
        $rows = DB::table('post_views')
            ->join('posts', 'posts.id', '=', 'post_views.post_id')
            ->join('categories', 'categories.id', '=', 'posts.primary_category_id')
            ->leftJoin('categories as parents', 'parents.id', '=', 'categories.parent_id')
            ->where('post_views.date', '>=', today()->subDays(29))
            ->groupByRaw('COALESCE(parents.id, categories.id), COALESCE(parents.name_bn, categories.name_bn), COALESCE(parents.name_en, categories.name_en)')
            ->selectRaw('COALESCE(parents.name_bn, categories.name_bn) as bn, COALESCE(parents.name_en, categories.name_en) as en, SUM(post_views.views) as v')
            ->orderByDesc('v')->limit(7)->get();

        return [
            'datasets' => [[
                'data' => $rows->pluck('v')->map(fn ($v) => (int) $v)->all(),
                'backgroundColor' => ['#0E2A5C', '#1B7A3A', '#B8913A', '#1C78C8', '#D7263D', '#64748B', '#7C3AED'],
                'borderWidth' => 0,
            ]],
            'labels' => $rows->map(fn ($r) => app()->getLocale() === 'bn' ? $r->bn : ($r->en ?: $r->bn))->all(),
        ];
    }

    protected function getOptions(): array
    {
        return ['plugins' => ['legend' => ['position' => 'bottom']], 'cutout' => '62%', 'scales' => ['x' => ['display' => false], 'y' => ['display' => false]]];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
