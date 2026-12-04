@extends('layouts.public')

@section('content')
<div class="container mt-8">
    <h1 class="section-title text-3xl">{{ t('ভিডিও', 'Videos') }}</h1>
    <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($videos as $video)
            <a href="{{ $video->url() }}" class="group">
                <div class="relative aspect-video overflow-hidden rounded-xl bg-ink-200 dark:bg-slate-800">
                    <img src="{{ $video->thumbnail() }}" alt="{{ $video->title }}" class="img-cover" loading="lazy" width="480" height="360">
                    <span class="absolute inset-0 flex items-center justify-center"><span class="rounded-full bg-accent p-3 text-white shadow-lg transition group-hover:scale-110"><x-ui-icon name="play"/></span></span>
                </div>
                <h2 class="mt-3 line-clamp-2 text-lg font-semibold leading-snug group-hover:text-brand">{{ $video->title }}</h2>
                <p class="text-xs text-ink-500">{{ ago($video->published_at) }}</p>
            </a>
        @endforeach
    </div>
    <div class="mt-8">{{ $videos->links() }}</div>
</div>
@endsection
