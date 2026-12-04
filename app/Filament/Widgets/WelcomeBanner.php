<?php

namespace App\Filament\Widgets;

use App\Filament\Resources;
use App\Support\Bangla;
use Filament\Widgets\Widget;

/** Greeting, today's three dates and one-click shortcuts for common newsroom tasks. */
class WelcomeBanner extends Widget
{
    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = 'full';

    protected static string $view = 'filament.widgets.welcome-banner';

    protected function getViewData(): array
    {
        $hour = now()->hour;
        $user = auth()->user();
        $actions = collect([
            ['label' => __('Write news'), 'icon' => 'heroicon-o-pencil-square', 'url' => Resources\PostResource::getUrl('create'), 'can' => 'create_post'],
            ['label' => __('Breaking news'), 'icon' => 'heroicon-o-bolt', 'url' => Resources\BreakingNewsResource::getUrl(), 'can' => 'view_any_breaking_news'],
            ['label' => __('Add notice'), 'icon' => 'heroicon-o-clipboard-document-list', 'url' => Resources\NoticeResource::getUrl(), 'can' => 'view_any_notice'],
            ['label' => __('Add result'), 'icon' => 'heroicon-o-academic-cap', 'url' => Resources\ResultResource::getUrl(), 'can' => 'view_any_result'],
            ['label' => __('Add job'), 'icon' => 'heroicon-o-briefcase', 'url' => Resources\JobCircularResource::getUrl(), 'can' => 'view_any_job_circular'],
            ['label' => __('Homepage builder'), 'icon' => 'heroicon-o-squares-2x2', 'url' => Resources\HomepageSectionResource::getUrl(), 'can' => 'view_any_homepage_section'],
            ['label' => __('Moderate comments'), 'icon' => 'heroicon-o-chat-bubble-left-ellipsis', 'url' => Resources\CommentResource::getUrl(), 'can' => 'view_any_comment'],
            ['label' => __('Ad manager'), 'icon' => 'heroicon-o-megaphone', 'url' => Resources\AdResource::getUrl(), 'can' => 'view_any_ad'],
        ])->filter(fn ($a) => $user?->can($a['can']))->values();

        return [
            'greeting' => __($hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening')),
            'name' => $user?->name,
            'dates' => [
                Bangla::localDate(now()),
                Bangla::banglaCalendarDate(now()),
                Bangla::hijriDate(now(), null, (int) setting('hijri_adjust', 0)),
            ],
            'actions' => $actions,
        ];
    }
}
