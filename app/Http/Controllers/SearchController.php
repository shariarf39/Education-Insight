<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\User;
use App\Services\SearchService;
use App\Support\Seo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function index(Request $request, SearchService $search): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer'],
            'reporter' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);
        $q = $filters['q'] ?? '';
        $hasQuery = filled($q) || collect($filters)->except('q')->filter()->isNotEmpty();

        return view('public.search', [
            'q' => $q,
            'filters' => $filters,
            'posts' => $hasQuery ? $search->search($q, $filters, (int) setting('posts_per_page', 12)) : null,
            'categories' => Category::active()->whereNull('parent_id')->orderBy('order')->get(['id', 'name_bn', 'name_en']),
            'reporters' => User::where('is_reporter', true)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'name_en']),
            'seo' => Seo::make(['title' => $q ? t('অনুসন্ধান', 'Search').': '.$q : t('অনুসন্ধান', 'Search'), 'noindex' => true]),
        ]);
    }

    public function suggest(Request $request, SearchService $search): JsonResponse
    {
        app()->setLocale($request->query('lang') === 'en' ? 'en' : 'bn');

        return response()->json($search->suggest(mb_substr((string) $request->query('q'), 0, 100)));
    }
}
