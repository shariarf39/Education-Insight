<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Support\Seo;
use Illuminate\View\View;

class TaxonomyController extends Controller
{
    public function tag(string $slug): View
    {
        $tag = Tag::where('slug', $slug)->firstOrFail();
        $posts = Post::published()->card()->whereHas('tags', fn ($q) => $q->where('tags.id', $tag->id))
            ->latest('published_at')->paginate((int) setting('posts_per_page', 12));

        return view('public.listing', [
            'heading' => '#'.$tag->name,
            'subheading' => t('ট্যাগ', 'Tag'),
            'posts' => $posts,
            'seo' => Seo::make(['title' => $tag->name, 'canonical' => $tag->url()]),
        ]);
    }

    public function reporter(string $slug): View
    {
        $reporter = User::with('media')->where('slug', $slug)->where('type', 'staff')->firstOrFail();
        $posts = Post::published()->card()->whereHas('reporters', fn ($q) => $q->where('users.id', $reporter->id))
            ->latest('published_at')->paginate((int) setting('posts_per_page', 12));

        $seo = Seo::make([
            'title' => $reporter->displayName(),
            'description' => $reporter->bio,
            'image' => $reporter->avatarUrl(),
            'type' => 'profile',
            'canonical' => $reporter->url(),
        ]);
        $seo->jsonLd[] = [
            '@context' => 'https://schema.org',
            '@type' => 'Person',
            'name' => $reporter->displayName(),
            'jobTitle' => $reporter->designation,
            'image' => $reporter->avatarUrl(),
            'worksFor' => ['@type' => 'NewsMediaOrganization', 'name' => site_name()],
            'sameAs' => array_values(array_filter((array) $reporter->social_links)),
        ];

        return view('public.reporter', compact('reporter', 'posts', 'seo'));
    }
}
