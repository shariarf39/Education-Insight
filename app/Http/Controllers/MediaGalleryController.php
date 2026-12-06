<?php

namespace App\Http\Controllers;

use App\Models\Epaper;
use App\Models\Gallery;
use App\Models\Video;
use App\Support\Bangla;
use App\Support\Seo;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class MediaGalleryController extends Controller
{
    public function videos(): View
    {
        return view('public.videos', [
            'videos' => Video::visible()->latest('published_at')->paginate(12),
            'seo' => Seo::make(['title' => t('ভিডিও', 'Videos')]),
        ]);
    }

    public function video(string $slug): View
    {
        $video = Video::visible()->where('slug', $slug)->firstOrFail();
        $seo = Seo::make(['title' => $video->title, 'description' => $video->description, 'image' => $video->thumbnail(), 'type' => 'video.other']);
        $seo->jsonLd[] = [
            '@context' => 'https://schema.org',
            '@type' => 'VideoObject',
            'name' => $video->title,
            'description' => $video->description ?: $video->title,
            'thumbnailUrl' => [$video->thumbnail()],
            'uploadDate' => ($video->published_at ?? $video->created_at)->toIso8601String(),
            'embedUrl' => $video->embedUrl(),
        ];

        return view('public.video', [
            'video' => $video,
            'more' => Video::visible()->whereKeyNot($video->id)->latest('published_at')->limit(8)->get(),
            'seo' => $seo,
        ]);
    }

    public function galleries(): View
    {
        return view('public.galleries', [
            'galleries' => Gallery::visible()->with('media')->latest('published_at')->paginate(12),
            'seo' => Seo::make(['title' => t('ফটো গ্যালারি', 'Photo gallery')]),
        ]);
    }

    public function gallery(string $slug): View
    {
        $gallery = Gallery::visible()->with('media')->where('slug', $slug)->firstOrFail();

        return view('public.gallery', [
            'gallery' => $gallery,
            'more' => Gallery::visible()->with('media')->whereKeyNot($gallery->id)->latest('published_at')->limit(4)->get(),
            'seo' => Seo::make(['title' => $gallery->title, 'description' => $gallery->description, 'image' => $gallery->getFirstMedia('photos')?->getAvailableUrl(['large'])]),
        ]);
    }

    public function epaper(?string $date = null): View
    {
        abort_unless(setting('epaper_enabled') === '1', 404);
        $epaper = $date
            ? Epaper::with('media')->where('is_published', true)->whereDate('date', Carbon::parse($date))->firstOrFail()
            : Epaper::with('media')->where('is_published', true)->latest('date')->first();

        return view('public.epaper', [
            'epaper' => $epaper,
            'dates' => Epaper::where('is_published', true)->latest('date')->limit(30)->pluck('date'),
            'seo' => Seo::make(['title' => t('ই-পেপার', 'E-paper').($epaper ? ' - '.Bangla::localDate($epaper->date) : '')]),
        ]);
    }
}
