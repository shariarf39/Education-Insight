<?php

namespace App\View\Composers;

use App\Models\BreakingNews;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Post;
use App\Services\ContentCache;
use App\Support\Bangla;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class LayoutComposer
{
    protected static ?array $cache = null;

    public function compose(View $view): void
    {
        if (static::$cache === null) {
            $locale = app()->getLocale();
            static::$cache = [
                'headerMenu' => $this->menu('header'),
                'mobileMenu' => $this->menu('mobile'),
                'footerMenu' => $this->menu('footer'),
                'footerPages' => ContentCache::remember('footer_pages', 3600, fn () => Page::where('is_active', true)->where('show_in_footer', true)->orderBy('order')->get(['id', 'title_bn', 'title_en', 'slug'])),
                'breaking' => ContentCache::remember('breaking', 120, fn () => $this->breaking()),
                'megaPosts' => ContentCache::remember('mega_posts', 600, fn () => $this->megaPosts()),
                'dates' => [
                    'en' => $locale === 'bn' ? Bangla::date(now()) : now()->format('l, j F Y'),
                    'bangla' => Bangla::banglaCalendarDate(now()),
                    'hijri' => Bangla::hijriDate(now(), null, (int) setting('hijri_adjust', 0)),
                ],
            ];
        }
        $view->with(static::$cache);
    }

    protected function menu(string $location): Collection
    {
        return ContentCache::remember('menu:'.$location, 3600, function () use ($location) {
            $menu = Menu::where('location', $location)->first();
            if (! $menu) {
                return collect();
            }

            return $menu->rootItems()->with([
                'category.parent', 'category.children.media', 'page',
                'children.category.parent', 'children.page', 'children.children.category.parent', 'children.children.page',
            ])->get();
        });
    }

    protected function breaking(): Collection
    {
        $items = BreakingNews::active()->with('post.primaryCategory')->limit(10)->get()
            ->map(fn ($b) => ['title' => $b->title, 'url' => $b->link()]);

        $posts = Post::published()->where('is_breaking', true)->where('published_at', '>=', now()->subDay())
            ->with('primaryCategory:id,slug')->latest('published_at')->limit(5)
            ->get(['id', 'title_bn', 'title_en', 'slug', 'slug_en', 'body_en', 'primary_category_id'])
            ->map(fn ($p) => ['title' => $p->title, 'url' => $p->url()]);

        return $items->concat($posts)->unique('title')->values();
    }

    /** Latest 3 posts for each category in the mega-menu. */
    protected function megaPosts(): array
    {
        $out = [];
        foreach ($this->menu('header') as $item) {
            if ($item->mega && $item->category) {
                $out[$item->id] = Post::published()->card()->inCategory($item->category)->latest('published_at')->limit(3)->get();
            }
        }

        return $out;
    }
}
