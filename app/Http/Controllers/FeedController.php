<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Post;
use App\Services\ContentCache;
use Illuminate\Http\Response;

/** RSS 2.0 feeds: site-wide and per category. */
class FeedController extends Controller
{
    public function index(): Response
    {
        $xml = ContentCache::remember('feed:all', 600, fn () => view('seo.rss', [
            'title' => setting('site_name_bn'),
            'link' => route('home'),
            'description' => setting('tagline_bn'),
            'posts' => Post::published()->card()->latest('published_at')->limit(50)->get(),
        ])->render());

        return response($xml, 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8']);
    }

    public function category(string $category): Response
    {
        $cat = Category::active()->where('slug', $category)->firstOrFail();
        $xml = ContentCache::remember('feed:cat:'.$cat->id, 600, fn () => view('seo.rss', [
            'title' => $cat->name_bn.' | '.setting('site_name_bn'),
            'link' => $cat->url(),
            'description' => $cat->description_bn ?: setting('tagline_bn'),
            'posts' => Post::published()->card()->inCategory($cat)->latest('published_at')->limit(50)->get(),
        ])->render());

        return response($xml, 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8']);
    }
}
