<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class TrafficChart extends ChartWidget
{
    public function getHeading(): ?string
    {
        return __('Traffic (article views)');
    }

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 2];

    protected static ?string $maxHeight = '280px';

    public ?string $filter = '7';

    protected function getFilters(): ?array
    {
        return ['7' => __('Last 7 days'), '30' => __('Last 30 days'), '90' => __('Last 90 days')];
    }

    protected function getData(): array
    {
        $days = (int) $this->filter;
        $rows = DB::table('post_views')->where('date', '>=', today()->subDays($days - 1))
            ->groupBy('date')->selectRaw('date, SUM(views) as views')->pluck('views', 'date');

        $labels = [];
        $data = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = today()->subDays($i);
            $labels[] = $d->format('d M');
            $data[] = (int) ($rows[$d->toDateString()] ?? 0);
        }

        return [
            'datasets' => [[
                'label' => __('Views'),
                'data' => $data,
                'fill' => true,
                'borderColor' => '#0E2A5C',
                'pointBackgroundColor' => '#B8913A',
                'backgroundColor' => 'rgba(27,122,58,0.10)',
                'tension' => 0.35,
            ]],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
