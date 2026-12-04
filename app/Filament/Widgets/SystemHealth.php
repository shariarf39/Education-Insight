<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Is the cron scheduler running? Queue backlog, last backup, cache driver. */
class SystemHealth extends Widget
{
    protected static ?int $sort = 8;

    protected int|string|array $columnSpan = ['md' => 1, 'xl' => 1];

    protected static string $view = 'filament.widgets.system-health';

    public static function canView(): bool
    {
        return auth()->user()?->can('manage_settings') ?? false;
    }

    protected function getViewData(): array
    {
        $beat = Cache::get('scheduler_heartbeat');
        $disk = Storage::disk(config('backup.backup.destination.disks')[0] ?? 'local');
        $backups = collect(rescue(fn () => $disk->files(config('backup.backup.name')), [], false))->filter(fn ($f) => str_ends_with($f, '.zip'));
        $last = $backups->map(fn ($f) => $disk->lastModified($f))->max();

        return [
            'schedulerOk' => $beat && Carbon::parse($beat)->gt(now()->subMinutes(3)),
            'beat' => $beat,
            'jobs' => rescue(fn () => DB::table('jobs')->count(), 0, false),
            'failed' => rescue(fn () => DB::table('failed_jobs')->count(), 0, false),
            'lastBackup' => $last ? Carbon::createFromTimestamp($last)->timezone(config('app.timezone')) : null,
            'cache' => config('cache.default'),
        ];
    }
}
