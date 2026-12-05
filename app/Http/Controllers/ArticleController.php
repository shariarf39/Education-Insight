<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Post;
use App\Services\ContentCache;
use App\Services\ShareCardService;
use App\Services\ViewCounter;
use App\Support\Bangla;
use App\Support\Seo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response as BaseResponse;

class ArticleController extends Controller
{
    public function show(Request $request, string $category, int $id, ?string $slug = null): BaseResponse
    {
        $preview = $request->boolean('preview') && $request->user()?->type === 'staff';

        $post = Post::with([
            'primaryCategory.parent', 'categories', 'tags', 'reporters.media', 'media',
        ])->when(! $preview, fn ($q) => $q->published())->findOrFail($id);

        $en = app()->getLocale() === 'en';
        if ($en && ! $post->hasEnglish()) {
            return redirect($post->url('bn'), 302);
        }

        // Canonical URL enforcement (also handles old slugs / moved categories → 301).
        $canonical = $post->url();
        $requested = $request->url();
        if (! $preview && rawurldecode($requested) !== rawurldecode($canonical)) {
            return redirect($canonical, 301);
        }

        $related = ContentCache::remember('related:'.$post->id, 900, function () use ($post) {
            // Hand-picked stories first (in the editor's order), then automatic suggestions.
            $picked = collect($post->related_ids ?? [])->map(fn ($id) => (int) $id)->filter()->values();
            $manual = $picked->isEmpty() ? collect() : Post::published()->card()->whereIn('id', $picked)->get()
                ->sortBy(fn ($p) => $picked->search($p->id))->values();

            $tagIds = $post->tags->pluck('id');
            $auto = Post::published()->card()->whereKeyNot($post->id)->whereNotIn('id', $manual->pluck('id'))
                ->where(fn ($q) => $q->where('primary_category_id', $post->primary_category_id)
                    ->when($tagIds->isNotEmpty(), fn ($q) => $q->orWhereHas('tags', fn ($t) => $t->whereIn('tags.id', $tagIds))))
                ->latest('published_at')->limit(max(0, 6 - $manual->count()))->get();

            return $manual->concat($auto)->values();
        });

        $previous = Post::published()->select('id', 'title_bn', 'title_en', 'slug', 'slug_en', 'primary_category_id')->with('primaryCategory:id,slug')
            ->where('published_at', '<', $post->published_at ?? now())->latest('published_at')->first();
        $next = Post::published()->select('id', 'title_bn', 'title_en', 'slug', 'slug_en', 'primary_category_id')->with('primaryCategory:id,slug')
            ->where('published_at', '>', $post->published_at ?? now())->oldest('published_at')->first();

        $comments = setting('comments_mode') === 'native' && $post->allow_comments
            ? Comment::approved()->where('post_id', $post->id)->whereNull('parent_id')->with('replies')->latest()->limit(50)->get()
            : collect();

        $crumbs = [['name' => t('প্রচ্ছদ', 'Home'), 'url' => lroute('home')]];
        if ($cat = $post->primaryCategory) {
            if ($cat->parent) {
                $crumbs[] = ['name' => $cat->parent->name, 'url' => $cat->parent->url()];
            }
            $crumbs[] = ['name' => $cat->name, 'url' => $cat->url()];
        }

        $seo = Seo::make([
            'title' => $post->metaTitle(),
            'description' => $post->metaDescription(),
            'keywords' => $post->seo_keywords ?: $post->tags->pluck('name')->implode(', '),
            'image' => $post->getFirstMediaUrl('og') ?: route('share-card', $post->id),
            'canonical' => $canonical,
            'type' => 'article',
            'noindex' => $preview,
            'alternates' => array_filter(['bn' => $post->url('bn'), 'en' => $post->hasEnglish() ? $post->url('en') : null]),
            'extraMeta' => [
                'article:published_time' => $post->published_at?->toIso8601String(),
                'article:modified_time' => $post->updated_at?->toIso8601String(),
                'article:section' => $post->primaryCategory?->name,
            ],
        ])->breadcrumbs($crumbs);
        $seo->jsonLd[] = $this->newsArticleSchema($post);

        $response = response()->view('public.article', compact('post', 'related', 'previous', 'next', 'comments', 'crumbs', 'seo', 'preview'));

        return $preview ? $response->header('X-Robots-Tag', 'noindex') : $response;
    }

    /** View counting via JS beacon (bots without JS are not counted; pages stay cacheable). */
    public function view(int $post, ViewCounter $counter): Response
    {
        $counter->record($post);

        return response()->noContent();
    }

    public function liveUpdates(Request $request, Post $post): JsonResponse
    {
        abort_unless($post->is_live && $post->isPublished(), 404);
        app()->setLocale($request->query('lang') === 'en' ? 'en' : 'bn');

        $updates = $post->liveUpdates()->when($request->query('after'), fn ($q, $after) => $q->where('id', '>', (int) $after))->limit(100)->get();

        return response()->json($updates->map(fn ($u) => [
            'id' => $u->id,
            'title' => $u->title,
            'body' => clean($u->body, 'news'),
            'pinned' => $u->is_pinned,
            'time' => Bangla::localDate($u->created_at, null, true),
            'ago' => Bangla::ago($u->created_at),
        ]));
    }

    public function shareCard(Post $post, ShareCardService $cards): BaseResponse
    {
        abort_unless($post->isPublished(), 404);
        $path = $cards->forPost($post);

        return response()->file($path, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'public, max-age=604800']);
    }

    protected function newsArticleSchema(Post $post): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'NewsArticle',
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $post->url()],
            'headline' => Str::limit($post->title, 110, ''),
            'description' => $post->metaDescription(),
            'image' => [$post->imageUrl('large')],
            'datePublished' => $post->published_at?->toIso8601String(),
            'dateModified' => $post->updated_at?->toIso8601String(),
            'inLanguage' => is_bn() ? 'bn-BD' : 'en',
            'articleSection' => $post->primaryCategory?->name,
            'keywords' => $post->tags->pluck('name')->implode(', '),
            'author' => $post->reporters->isNotEmpty()
                ? $post->reporters->map(fn ($r) => ['@type' => 'Person', 'name' => $r->displayName(), 'url' => $r->url()])->all()
                : [['@type' => 'Organization', 'name' => site_name()]],
            'publisher' => [
                '@type' => 'NewsMediaOrganization',
                'name' => site_name(),
                'logo' => ['@type' => 'ImageObject', 'url' => setting('logo') ? storage_url(setting('logo')) : asset('images/logo.svg')],
            ],
            'isAccessibleForFree' => true,
        ];
    }
}
