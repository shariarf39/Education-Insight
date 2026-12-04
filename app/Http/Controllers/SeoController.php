<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\SitemapIndex;
use Spatie\Sitemap\Tags\Url;

/**
 * Sitemap index, monthly post sitemaps, Google News sitemap (last 48h) and robots.txt.
 * Output is cached and refreshed automatically through the content cache version.
 */
class SeoController extends Controller
{
    public function robots(): Response
    {
        $body = str_replace('{APP_URL}', rtrim(config('app.url'), '/'), (string) setting('robots_txt'));

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemapIndex(): Response
    {
        $xml = Cache::remember('sitemap:index', 3600, function () {
            $index = SitemapIndex::create()
                ->add(route('sitemap.news'))
                ->add(route('sitemap.pages'));
            Post::published()->selectRaw('YEAR(published_at) y, MONTH(published_at) m, MAX(updated_at) lm')
                ->groupBy('y', 'm')->orderByDesc('y')->orderByDesc('m')->get()
                ->each(fn ($row) => $index->add(
                    \Spatie\Sitemap\Tags\Sitemap::create(route('sitemap.posts', [$row->y, str_pad($row->m, 2, '0', STR_PAD_LEFT)]))
                        ->setLastModificationDate(\Illuminate\Support\Carbon::parse($row->lm))
                ));

            return $index->render();
        });

        return $this->xml($xml);
    }

    public function postsSitemap(int $year, int $month): Response
    {
        $xml = Cache::remember("sitemap:posts:$year:$month", 3600, function () use ($year, $month) {
            $sitemap = Sitemap::create();
            Post::published()->with('primaryCategory:id,slug')
                ->select('id', 'slug', 'slug_en', 'title_en', 'title_bn', 'body_en', 'primary_category_id', 'updated_at', 'published_at')
                ->whereYear('published_at', $year)->whereMonth('published_at', $month)
                ->orderByDesc('published_at')->chunk(500, function ($posts) use ($sitemap) {
                    foreach ($posts as $post) {
                        $sitemap->add(Url::create($post->url('bn'))->setLastModificationDate($post->updated_at)
                            ->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY)->setPriority(0.7));
                        if ($post->hasEnglish()) {
                            $sitemap->add(Url::create($post->url('en'))->setLastModificationDate($post->updated_at)->setPriority(0.6));
                        }
                    }
                });

            return $sitemap->render();
        });
        abort_if(! str_contains($xml, '<url>'), 404);

        return $this->xml($xml);
    }

    public function pagesSitemap(): Response
    {
        $xml = Cache::remember('sitemap:pages', 3600, function () {
            $sitemap = Sitemap::create()
                ->add(Url::create(route('home'))->setChangeFrequency(Url::CHANGE_FREQUENCY_ALWAYS)->setPriority(1.0))
                ->add(Url::create(route('en.home'))->setPriority(0.8));
            foreach (Category::active()->with('parent')->get() as $category) {
                app()->setLocale('bn');
                $sitemap->add(Url::create($category->url())->setChangeFrequency(Url::CHANGE_FREQUENCY_HOURLY)->setPriority(0.8));
            }
            foreach (Page::where('is_active', true)->get() as $page) {
                $sitemap->add(Url::create($page->url())->setPriority(0.3));
            }
            foreach (['notices.index', 'results.index', 'jobs.index', 'routines.index', 'calendar', 'videos.index', 'galleries.index'] as $name) {
                $sitemap->add(Url::create(route($name))->setChangeFrequency(Url::CHANGE_FREQUENCY_DAILY)->setPriority(0.6));
            }

            return $sitemap->render();
        });

        return $this->xml($xml);
    }

    /** Google News sitemap: articles from the last 48 hours. */
    public function newsSitemap(): Response
    {
        $xml = Cache::remember('sitemap:news', 600, function () {
            $posts = Post::published()->with(['primaryCategory:id,slug', 'tags:id,name_bn'])
                ->where('published_at', '>=', now()->subHours(48))->latest('published_at')->limit(1000)->get();

            return view('seo.news-sitemap', ['posts' => $posts])->render();
        });

        return $this->xml($xml);
    }

    protected function xml(string $xml): Response
    {
        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
