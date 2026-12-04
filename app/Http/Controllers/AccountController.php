<?php

namespace App\Http\Controllers;

use App\Models\Bookmark;
use App\Models\Category;
use App\Models\Post;
use App\Support\Seo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load('followedCategories');

        return view('public.account', [
            'user' => $user,
            'bookmarks' => Post::published()->card()->whereIn('id', $user->bookmarks()->pluck('post_id'))->latest('published_at')->paginate(12),
            'followed' => $user->followedCategories,
            'feed' => $user->followedCategories->isNotEmpty()
                ? Post::published()->card()->inCategory($user->followedCategories->pluck('id')->all())->latest('published_at')->limit(8)->get()
                : collect(),
            'comments' => $user->comments()->with('post:id,title_bn,title_en,slug,primary_category_id', 'post.primaryCategory:id,slug')->latest()->limit(20)->get(),
            'categories' => Category::active()->whereNull('parent_id')->orderBy('order')->get(),
            'seo' => Seo::make(['title' => t('আমার অ্যাকাউন্ট', 'My account'), 'noindex' => true]),
        ]);
    }

    public function toggleBookmark(Request $request, Post $post): JsonResponse
    {
        $bookmark = Bookmark::where('user_id', $request->user()->id)->where('post_id', $post->id)->first();
        $bookmark ? $bookmark->delete() : Bookmark::create(['user_id' => $request->user()->id, 'post_id' => $post->id]);

        return response()->json(['bookmarked' => ! $bookmark]);
    }

    public function toggleFollow(Request $request, Category $category): JsonResponse
    {
        $result = $request->user()->followedCategories()->toggle($category->id);

        return response()->json(['following' => ! empty($result['attached'])]);
    }
}
