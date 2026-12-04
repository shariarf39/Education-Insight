<?php

namespace App\Services;

use App\Models\CalendarEvent;
use App\Models\Category;
use App\Models\Gallery;
use App\Models\HomepageSection;
use App\Models\JobCircular;
use App\Models\Notice;
use App\Models\Poll;
use App\Models\Post;
use App\Models\Result;
use App\Models\Routine;
use App\Models\Video;
use Illuminate\Support\Collection;

/**
 * Resolves the data for each homepage section configured in the Section Builder.
 * Every section is cached as a fragment and invalidated when content changes.
 */
class HomepageService
{
    public function sections(): Collection
    {
        return ContentCache::remember('homepage:sections', 600, fn () => HomepageSection::where('is_active', true)
            ->with('category')->orderBy('order')->get());
    }

    public function data(HomepageSection $section): array
    {
        return ContentCache::remember('homepage:section:'.$section->id.':'.$section->updated_at?->timestamp, 300, fn () => $this->resolve($section));
    }

    protected function resolve(HomepageSection $s): array
    {
        $limit = max(1, $s->limit);

        return match ($s->type) {
            'lead' => $this->lead($limit),
            'latest_popular' => [
                'latest' => Post::forHomepage()->card()->latest('published_at')->limit($limit)->get(),
                'popular_today' => $this->mostRead(1, $limit),
                'popular_week' => $this->mostRead(7, $limit),
            ],
            'category' => $s->category ? [
                'posts' => Post::forHomepage()->card()->inCategory($s->category)->latest('published_at')->limit($limit)->get(),
                'category' => $s->category->load('children'),
            ] : ['posts' => collect(), 'category' => null],
            'opinion' => [
                'posts' => Post::forHomepage()->card()->with('reporters.media')
                    ->inCategory(Category::whereIn('slug', (array) $s->setting('category_slugs', ['opinion', 'interview']))->pluck('id')->all())
                    ->latest('published_at')->limit($limit)->get(),
            ],
            'results' => [
                'results' => Result::visible()->latest('result_date')->limit($limit)->get(),
                'posts' => $s->category ? Post::forHomepage()->card()->inCategory($s->category)->latest('published_at')->limit(4)->get() : collect(),
                'links' => json_decode((string) setting('result_quick_links'), true) ?: [],
            ],
            'jobs' => [
                'jobs' => JobCircular::visible()->open()->orderBy('deadline')->limit($limit)->get(),
                'posts' => $s->category ? Post::forHomepage()->card()->inCategory($s->category)->latest('published_at')->limit(4)->get() : collect(),
            ],
            'notices' => ['notices' => Notice::visible()->with('media')->latest('notice_date')->limit($limit)->get()],
            'routines' => ['routines' => Routine::visible()->with('media')->latest('published_date')->limit($limit)->get()],
            'videos' => ['videos' => Video::visible()->latest('published_at')->limit($limit)->get()],
            'gallery' => ['galleries' => Gallery::visible()->with('media')->latest('published_at')->limit($limit)->get()],
            'poll_calendar' => [
                'poll' => Poll::running()->with('options')->latest()->first(),
                'events' => CalendarEvent::upcoming()->limit($limit)->get(),
            ],
            default => [],
        };
    }

    protected function lead(int $limit): array
    {
        $lead = Post::forHomepage()->card()->where('is_lead', true)->latest('published_at')->first()
            ?? Post::forHomepage()->card()->latest('published_at')->first();
        $others = Post::forHomepage()->card()
            ->when($lead, fn ($q) => $q->whereKeyNot($lead->id))
            ->where(fn ($q) => $q->where('is_featured', true)->orWhere('is_lead', true))
            ->latest('published_at')->limit(max(4, $limit - 1))->get();
        if ($others->count() < 4) {
            $others = $others->merge(Post::forHomepage()->card()
                ->whereNotIn('id', $others->pluck('id')->push($lead?->id)->filter())
                ->latest('published_at')->limit(4 - $others->count())->get());
        }

        return ['lead' => $lead, 'others' => $others, 'trending' => Post::forHomepage()->card()->where('is_trending', true)->latest('published_at')->limit(6)->get()];
    }

    public function mostRead(int $days, int $limit = 6): Collection
    {
        return ContentCache::remember("most_read:$days:$limit", 900, function () use ($days, $limit) {
            $ids = \DB::table('post_views')->where('date', '>=', today()->subDays($days - 1))
                ->groupBy('post_id')->orderByRaw('SUM(views) DESC')->limit($limit)->pluck('post_id');
            $posts = Post::published()->card()->whereIn('id', $ids)->get()->sortBy(fn ($p) => $ids->search($p->id))->values();
            if ($posts->count() < $limit) {
                $posts = $posts->merge(Post::published()->card()->whereNotIn('id', $posts->pluck('id'))
                    ->where('published_at', '>=', now()->subDays(max($days, 30)))
                    ->orderByDesc('views_count')->limit($limit - $posts->count())->get());
            }

            return $posts;
        });
    }
}
