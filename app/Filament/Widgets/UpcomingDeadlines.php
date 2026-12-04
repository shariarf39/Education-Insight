<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\CalendarEventResource;
use App\Filament\Resources\JobCircularResource;
use App\Models\CalendarEvent;
use App\Models\JobCircular;
use Filament\Widgets\Widget;

/** Job application deadlines and education-calendar events in the next 30 days. */
class UpcomingDeadlines extends Widget
{
    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = ['md' => 1, 'xl' => 1];

    protected static string $view = 'filament.widgets.upcoming-deadlines';

    protected function getViewData(): array
    {
        $jobs = JobCircular::visible()->whereBetween('deadline', [today(), today()->addDays(30)])->orderBy('deadline')->limit(5)->get()
            ->map(fn ($j) => ['title' => $j->title_bn, 'date' => $j->deadline, 'type' => 'job', 'url' => JobCircularResource::getUrl()]);
        $events = CalendarEvent::where('is_active', true)->whereBetween('starts_on', [today(), today()->addDays(30)])->orderBy('starts_on')->limit(5)->get()
            ->map(fn ($e) => ['title' => $e->title_bn, 'date' => $e->starts_on, 'type' => $e->event_type, 'url' => CalendarEventResource::getUrl()]);

        return ['items' => $jobs->concat($events)->sortBy('date')->take(8)->values()];
    }
}
