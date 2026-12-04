<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;
use Spatie\Activitylog\Models\Activity;

/** Latest changes made in the admin panel (who did what, when). */
class RecentActivity extends Widget
{
    protected static ?int $sort = 7;

    protected int|string|array $columnSpan = ['md' => 1, 'xl' => 1];

    protected static string $view = 'filament.widgets.recent-activity';

    protected static ?string $pollingInterval = '60s';

    public static function canView(): bool
    {
        return auth()->user()?->can('view_activity_log') ?? false;
    }

    protected function getViewData(): array
    {
        return [
            'items' => Activity::with('causer')->latest()->limit(8)->get()->map(function (Activity $a) {
                $name = $a->subject?->title_bn ?? $a->subject?->name_bn ?? $a->subject?->title ?? $a->subject?->name ?? ('#'.$a->subject_id);

                return [
                    'who' => $a->causer?->name ?? 'System',
                    'event' => $a->event,
                    'what' => class_basename((string) $a->subject_type),
                    'name' => \Illuminate\Support\Str::limit((string) $name, 55),
                    'when' => $a->created_at,
                ];
            }),
        ];
    }
}
