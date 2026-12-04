@extends('layouts.public')

@section('content')
<div class="container mt-8">
    <h1 class="section-title text-3xl">{{ t('ফটো গ্যালারি', 'Photo gallery') }}</h1>
    <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($galleries as $gallery)
            <a href="{{ $gallery->url() }}" class="group relative block overflow-hidden rounded-xl">
                <div class="aspect-[4/3] bg-ink-200 dark:bg-slate-800"><img src="{{ $gallery->coverUrl() }}" alt="{{ $gallery->title }}" class="img-cover" loading="lazy"></div>
                <span class="absolute inset-0 bg-gradient-to-t from-black/80 to-transparent"></span>
                <span class="absolute left-3 top-3 badge bg-black/60 text-white"><x-ui-icon name="photo" class="h-3.5 w-3.5"/>{{ bn($gallery->getMedia('photos')->count()) }}</span>
                <h2 class="absolute inset-x-0 bottom-0 p-4 font-semibold leading-snug text-white">{{ $gallery->title }}</h2>
            </a>
        @endforeach
    </div>
    <div class="mt-8">{{ $galleries->links() }}</div>
</div>
@endsection
