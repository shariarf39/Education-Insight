@extends('layouts.public')

@section('content')
<div class="container mt-8 grid gap-8 lg:grid-cols-12">
    <article class="lg:col-span-8">
        <div class="aspect-video overflow-hidden rounded-xl bg-black">
            <iframe src="{{ $video->embedUrl() }}?rel=0" title="{{ $video->title }}" class="h-full w-full" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
        </div>
        <h1 class="mt-5 text-2xl font-bold leading-snug md:text-3xl">{{ $video->title }}</h1>
        <p class="mt-1 text-sm text-ink-500">{{ local_date($video->published_at, true) }}</p>
        @if ($video->description)<p class="mt-4 whitespace-pre-line text-ink-700 dark:text-slate-300">{{ $video->description }}</p>@endif
    </article>
    <aside class="lg:col-span-4">
        <x-section-heading :title="t('আরও ভিডিও', 'More videos')" :url="lroute('videos.index')"/>
        <div class="space-y-4">
            @foreach ($more as $v)
                <a href="{{ $v->url() }}" class="group flex gap-3">
                    <img src="{{ $v->thumbnail() }}" alt="" class="aspect-video w-36 shrink-0 rounded-lg object-cover" loading="lazy">
                    <span class="line-clamp-3 text-sm font-semibold group-hover:text-brand">{{ $v->title }}</span>
                </a>
            @endforeach
        </div>
    </aside>
</div>
@endsection
