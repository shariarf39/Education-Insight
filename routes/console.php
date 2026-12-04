<?php

use App\Models\Poll;
use App\Services\AdService;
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

Schedule::command('portal:publish-scheduled')->everyMinute()->withoutOverlapping();
Schedule::command('portal:flush-views')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('portal:close-polls')->hourly();
Schedule::command('backup:clean')->daily()->at('01:00');
Schedule::command('backup:run')->daily()->at('01:30');
Schedule::command('activitylog:clean')->weekly();
Schedule::command('queue:prune-failed --hours=168')->daily();

// Heartbeat shown on the admin dashboard ("Scheduler: Running").
Schedule::call(fn () => \Illuminate\Support\Facades\Cache::forever('scheduler_heartbeat', now()->toIso8601String()))
    ->everyMinute()->name('scheduler-heartbeat');
