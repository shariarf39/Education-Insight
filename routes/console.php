<?php

use App\Models\Poll;
use App\Services\AdService;
use App\Services\FacebookImporter;
use App\Services\PostService;
use App\Services\ViewCounter;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('portal:publish-scheduled', function (PostService $posts) {
    $this->info('Published '.$posts->publishDue().' scheduled post(s).');
})->purpose('Publish scheduled posts whose time has come');

Artisan::command('portal:flush-views', function (ViewCounter $views, AdService $ads) {
    $count = $views->flush();
    $ads->flushImpressions();
    $this->info("Flushed {$count} buffered view(s).");
})->purpose('Write buffered article views and ad impressions to the database');

Artisan::command('portal:close-polls', function () {
    $closed = Poll::where('is_closed', false)->whereNotNull('ends_at')->where('ends_at', '<', now())->update(['is_closed' => true]);
    $this->info("Closed {$closed} poll(s).");
})->purpose('Close polls past their end date');

Artisan::command('portal:import-facebook {--limit=25 : How many recent Facebook posts to check} {--publish : Publish immediately instead of saving as drafts}', function (FacebookImporter $facebook) {
    if (! $facebook->isConfigured()) {
        $this->warn('Facebook is not connected: set FACEBOOK_PAGE_ID and FACEBOOK_PAGE_TOKEN in .env.');

        return 1;
    }
    $r = $facebook->import((int) $this->option('limit'), $this->option('publish') ?: null);
    \Illuminate\Support\Facades\Cache::forever('facebook_last_import', ['at' => now()->toIso8601String()] + \Illuminate\Support\Arr::except($r, 'posts'));
    $this->info("Imported {$r['imported']} · already imported {$r['existing']} · without text {$r['empty']} · failed {$r['failed']}");

    return 0;
})->purpose('Import new posts from the newsroom Facebook page');

Schedule::command('portal:publish-scheduled')->everyMinute()->withoutOverlapping();
Schedule::command('portal:flush-views')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('portal:close-polls')->hourly();
Schedule::command('portal:import-facebook')->hourly()->withoutOverlapping()
    ->when(fn () => setting('facebook_auto_import', '0') === '1' && app(FacebookImporter::class)->isConfigured());
Schedule::command('backup:clean')->daily()->at('01:00');
Schedule::command('backup:run')->daily()->at('01:30');
Schedule::command('activitylog:clean')->weekly();
Schedule::command('queue:prune-failed --hours=168')->daily();

// Heartbeat shown on the admin dashboard ("Scheduler: Running").
Schedule::call(fn () => \Illuminate\Support\Facades\Cache::forever('scheduler_heartbeat', now()->toIso8601String()))
    ->everyMinute()->name('scheduler-heartbeat');
