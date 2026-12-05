<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Services\HomepageService;
use App\Support\Bangla;
use App\Support\Seo;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(HomepageService $homepage): View
    {
        $sections = $homepage->sections()->map(fn ($section) => [
            'section' => $section,
            'data' => $homepage->data($section),
        ]);

        $seo = Seo::make([
            'canonical' => lroute('home'),
            'alternates' => ['bn' => route('home'), 'en' => route('en.home')],
            'jsonLd' => [Seo::organization(), Seo::website()],
        ]);


        return view('public.home', compact('sections', 'seo'));
    }

    /** Polled by the "Latest news" list for live updates. */
    public function latest(): JsonResponse
    {
        app()->setLocale(request('lang') === 'en' ? 'en' : 'bn');

        $posts = Post::published()->card()->latest('published_at')->limit(10)->get()
            ->map(fn (Post $p) => ['id' => $p->id, 'title' => $p->title, 'url' => $p->url(), 'time' => Bangla::ago($p->published_at)]);

        return response()->json($posts)->header('Cache-Control', 'public, max-age=60');
    }
}
