<?php

namespace App\Filament\Concerns;

/**
 * A short, friendly explanation under every list page title, so each screen
 * says what it is for. Text is translated via lang/bn.json.
 */
trait HasPageDescription
{
    public const DESCRIPTIONS = [
        'PostResource' => 'Write, review, schedule and publish news stories. Use the tabs to filter by status.',
        'CategoryResource' => 'Sections of the website. Drag rows to change the order in menus.',
        'TagResource' => 'Topics attached to stories. Merge duplicates with the bulk action.',
        'CommentResource' => 'Approve, mark as spam or delete reader comments. Pending comments are shown first.',
        'BlockedIpResource' => 'Visitors blocked from commenting.',
        'HomepageSectionResource' => 'Build the homepage: add sections, drag to reorder, switch them on or off.',
        'MenuResource' => 'Header, mobile and footer menus of the website.',
        'BreakingNewsResource' => 'Short lines shown in the red breaking-news ticker. They expire automatically.',
        'NoticeResource' => 'Official notices from the ministry, boards, UGC and universities, with PDF downloads.',
        'ResultResource' => 'Exam results with pass rate, GPA-5 count and official result links.',
        'JobCircularResource' => 'Job circulars with deadlines. The site shows a countdown badge for each.',
        'RoutineResource' => 'Class and exam routines for download.',
        'CalendarEventResource' => 'Exam, admission, result and holiday dates for the education calendar.',
        'MediaResource' => 'Every image and file uploaded to the site. Add alt text to improve accessibility and SEO.',
        'GalleryResource' => 'Photo galleries shown on the photo page and homepage.',
        'VideoResource' => 'YouTube videos shown in the video section.',
        'EpaperResource' => 'Daily e-paper editions: page images and an optional PDF.',
        'PollResource' => 'Reader polls with live results.',
        'SubscriberResource' => 'Newsletter subscribers. Export the list or send a digest.',
        'PushNotificationResource' => 'Browser push notifications for breaking news.',
        'ContactMessageResource' => 'Messages sent through the contact form.',
        'AdResource' => 'Banner and AdSense ads, their schedule and performance.',
        'AdPositionResource' => 'Places on the website where ads can appear.',
        'RedirectResource' => 'Send old links to new pages (301). Created automatically when a slug changes.',
        'UserResource' => 'Staff accounts, roles and reporter profiles.',
        'RoleResource' => 'What each role is allowed to do.',
        'PageResource' => 'Static pages such as About, Contact and Privacy Policy.',
        'ActivityResource' => 'Every change made in the admin panel: who, what and when.',
        'LoginHistoryResource' => 'Successful and failed logins to the admin panel.',
    ];

    public function getSubheading(): ?string
    {
        $text = self::DESCRIPTIONS[class_basename(static::getResource())] ?? null;

        return $text ? __($text) : null;
    }
}
