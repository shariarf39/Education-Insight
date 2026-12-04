<?php

namespace App\Filament\Widgets;

use App\Models\User;
use Filament\Widgets\ChartWidget;
use Illuminate\Database\Eloquent\Builder;

/** Stories published per reporter in the last 7 days. */
class ReporterOutput extends ChartWidget
{
    protected static ?int $sort = 9;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $maxHeight = '260px';

    public function getHeading(): ?string
    {
        return __('Reporter output (last 7 days)');
    }

    protected function getData(): array
    {
        $rows = User::query()->where('is_reporter', true)
            ->withCount(['posts as week_posts' => fn (Builder $query) => $query->where('status', 'published')->where('published_at', '>=', now()->subDays(7))])
            ->orderByDesc('week_posts')->limit(12)->get(['id', 'name', 'name_en']);

        return [
            'datasets' => [[
                'label' => __('Posts'),
                'data' => $rows->pluck('week_posts')->all(),
                'backgroundColor' => $rows->keys()->map(fn ($i) => $i % 2 ? '#1B7A3A' : '#0E2A5C')->all(),
                'borderRadius' => 6,
            ]],
            'labels' => $rows->map(fn ($u) => app()->getLocale() === 'bn' ? $u->name : ($u->name_en ?: $u->name))->all(),
        ];
    }

    protected function getOptions(): array
    {
        return ['plugins' => ['legend' => ['display' => false]], 'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]]];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
