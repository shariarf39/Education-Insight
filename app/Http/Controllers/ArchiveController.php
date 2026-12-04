<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Post;
use App\Support\Bangla;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ArchiveController extends Controller
{
    public function show(Request $request, ?string $date = null): View
    {
        $day = $date ? Carbon::parse($date) : today();
        abort_if($day->isFuture(), 404);

        $posts = Post::published()->card()->whereDate('published_at', $day)
            ->when($request->integer('category'), fn ($q, $c) => $q->inCategory($c))
            ->latest('published_at')->paginate(30)->withQueryString();

        return view('public.archive', [
            'day' => $day,
            'posts' => $posts,
            'categories' => Category::active()->whereNull('parent_id')->orderBy('order')->get(['id', 'name_bn', 'name_en']),
            'seo' => Seo::make([
                'title' => t('আর্কাইভ', 'Archive').': '.Bangla::localDate($day),
                'canonical' => lroute('archive', $day->toDateString()),
            ]),
        ]);
    }
}
