<?php

namespace App\Filament\Pages;

use App\Models\Category;
use App\Models\Post;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Views per post / category / reporter over a date range, exportable to CSV. */
class Reports extends Page
{
    use \App\Filament\Concerns\TranslatesPageLabels;
    protected static ?string $navigationIcon = 'heroicon-o-presentation-chart-line';

    protected static ?string $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'Reports & analytics';

    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.pages.reports';

    public string $from = '';

    public string $to = '';

    public string $tab = 'posts';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('view_reports') ?? false;
    }

    public function mount(): void
    {
        $this->from = today()->subDays(29)->toDateString();
        $this->to = today()->toDateString();
    }

    protected function range(): array
    {
        return [Carbon::parse($this->from ?: today()->subDays(29))->startOfDay(), Carbon::parse($this->to ?: today())->endOfDay()];
    }

    public function postRows(): Collection
    {
        [$from, $to] = $this->range();

        return DB::table('post_views')->join('posts', 'posts.id', '=', 'post_views.post_id')
            ->leftJoin('categories', 'categories.id', '=', 'posts.primary_category_id')
            ->whereBetween('post_views.date', [$from->toDateString(), $to->toDateString()])
            ->groupBy('posts.id', 'posts.title_bn', 'categories.name_bn', 'posts.published_at')
            ->selectRaw('posts.id, posts.title_bn as title, categories.name_bn as category, posts.published_at, SUM(post_views.views) as views')
            ->orderByDesc('views')->limit(100)->get();
    }

    public function categoryRows(): Collection
    {
        [$from, $to] = $this->range();

        return DB::table('post_views')->join('posts', 'posts.id', '=', 'post_views.post_id')
            ->join('categories', 'categories.id', '=', 'posts.primary_category_id')
            ->whereBetween('post_views.date', [$from->toDateString(), $to->toDateString()])
            ->groupBy('categories.id', 'categories.name_bn')
            ->selectRaw('categories.name_bn as name, COUNT(DISTINCT posts.id) as posts, SUM(post_views.views) as views')
            ->orderByDesc('views')->get();
    }

    public function reporterRows(): Collection
    {
        [$from, $to] = $this->range();

        $views = DB::table('post_views')->join('post_reporter', 'post_reporter.post_id', '=', 'post_views.post_id')
            ->whereBetween('post_views.date', [$from->toDateString(), $to->toDateString()])
            ->groupBy('post_reporter.user_id')->selectRaw('post_reporter.user_id, SUM(post_views.views) as views')->pluck('views', 'user_id');

        return DB::table('users')->join('post_reporter', 'post_reporter.user_id', '=', 'users.id')
            ->join('posts', 'posts.id', '=', 'post_reporter.post_id')
            ->where('posts.status', Post::STATUS_PUBLISHED)->whereBetween('posts.published_at', [$from, $to])
            ->groupBy('users.id', 'users.name')->selectRaw('users.id, users.name, COUNT(posts.id) as posts')
            ->get()->map(fn ($r) => (object) [...(array) $r, 'views' => (int) ($views[$r->id] ?? 0)])->sortByDesc('views')->values();
    }

    public function rows(): Collection
    {
        return match ($this->tab) {
            'categories' => $this->categoryRows(),
            'reporters' => $this->reporterRows(),
            default => $this->postRows(),
        };
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')->label('Export CSV')->icon('heroicon-o-arrow-down-tray')
                ->action(function (): StreamedResponse {
                    $rows = $this->rows();

                    return response()->streamDownload(function () use ($rows) {
                        $out = fopen('php://output', 'w');
                        fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Bangla correctly
                        if ($first = $rows->first()) {
                            fputcsv($out, array_keys((array) $first));
                        }
                        foreach ($rows as $row) {
                            fputcsv($out, (array) $row);
                        }
                        fclose($out);
                    }, "report-{$this->tab}-{$this->from}-{$this->to}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
                }),
        ];
    }
}
