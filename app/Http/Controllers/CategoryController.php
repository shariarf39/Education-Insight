<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Post;
use App\Services\HomepageService;
use App\Support\Seo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function show(Request $request, HomepageService $homepage, string $category, ?string $subcategory = null): View
    {
        $parent = Category::active()->where('slug', $category)->whereNull('parent_id')->firstOrFail();
        $current = $subcategory
            ? Category::active()->where('slug', $subcategory)->where('parent_id', $parent->id)->firstOrFail()
            : $parent;
        $current->load(['children', 'parent']);
        $parent->load('children');

        $perPage = (int) setting('posts_per_page', 12);
        $base = Post::published()->card()->with('reporters:id,name,name_en,slug')->inCategory($current)->latest('published_at');

        $lead = $request->integer('page', 1) === 1 ? (clone $base)->first() : null;
        $posts = (clone $base)->when($lead, fn ($q) => $q->whereKeyNot($lead->id))->paginate($perPage)->withQueryString();

        $crumbs = [['name' => t('প্রচ্ছদ', 'Home'), 'url' => lroute('home')]];
        if ($current->parent) {
            $crumbs[] = ['name' => $current->parent->name, 'url' => $current->parent->url()];
        }
        $crumbs[] = ['name' => $current->name, 'url' => $current->url()];

        $seo = Seo::make([
            'title' => $current->seo_title ?: $current->name,
            'description' => $current->seo_description ?: $current->description,
            'canonical' => $current->url().($posts->currentPage() > 1 ? '?page='.$posts->currentPage() : ''),
            'alternates' => [
                'bn' => $subcategory ? route('subcategory', [$category, $subcategory]) : route('category', $category),
                'en' => $subcategory ? route('en.subcategory', [$category, $subcategory]) : route('en.category', $category),
            ],
        ])->breadcrumbs($crumbs);

        return view('public.category', [
            'category' => $current,
            'parent' => $parent,
            'lead' => $lead,
            'posts' => $posts,
            'mostRead' => $homepage->mostRead(7, 6),
            'crumbs' => $crumbs,
            'seo' => $seo,
            'layout' => in_array($request->query('view'), ['grid', 'list'], true) ? $request->query('view') : 'grid',
        ]);
    }

    /** JSON endpoint for infinite scroll. */
    public function more(Request $request, Category $category): JsonResponse
    {
        app()->setLocale($request->query('lang') === 'en' ? 'en' : 'bn');
        $posts = Post::published()->card()->inCategory($category)->latest('published_at')
            ->paginate((int) setting('posts_per_page', 12))->withQueryString();

        return response()->json([
            'html' => view('public.partials.post-cards', ['posts' => $posts, 'layout' => $request->query('view', 'grid')])->render(),
            'next' => $posts->nextPageUrl(),
        ]);
    }
}
