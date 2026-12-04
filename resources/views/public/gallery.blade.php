@extends('layouts.public')

@php
    $photos = $gallery->getMedia('photos');
    $images = $photos->map(fn ($m) => ['src' => $m->getUrl('large') ?: $m->getUrl(), 'caption' => $m->getCustomProperty('caption') ?: ''])->values();
@endphp

@section('content')
<div class="container mt-8" x-data="lightbox({{ Js::from($images) }})" @keydown.window.escape="close()" @keydown.window.arrow-right="index !== null && next()" @keydown.window.arrow-left="index !== null && prev()">
    <h1 class="text-3xl font-bold">{{ $gallery->title }}</h1>
    <p class="mt-1 text-sm text-ink-500">{{ local_date($gallery->published_at) }}@if($gallery->photographer) · {{ t('ছবি', 'Photos') }}: {{ $gallery->photographer }}@endif</p>
    @if ($gallery->description)<p class="mt-3 max-w-3xl text-ink-700 dark:text-slate-300">{{ $gallery->description }}</p>@endif

    <div class="mt-6 columns-1 gap-4 sm:columns-2 lg:columns-3">
        @foreach ($photos as $i => $photo)
            <figure class="mb-4 break-inside-avoid">
                <button @click="open({{ $i }})" class="block w-full overflow-hidden rounded-xl" aria-label="Open photo {{ $i + 1 }}">
                    <img src="{{ $photo->getUrl('thumb') ?: $photo->getUrl() }}" alt="{{ $photo->getCustomProperty('caption') ?: $gallery->title }}" class="w-full transition hover:scale-[1.02]" loading="lazy">
                </button>
                @if ($photo->getCustomProperty('caption'))<figcaption class="mt-1 text-sm text-ink-500">{{ $photo->getCustomProperty('caption') }}</figcaption>@endif
            </figure>
        @endforeach
    </div>

    <div x-show="index !== null" x-cloak class="fixed inset-0 z-50 flex flex-col items-center justify-center bg-black/95 p-4" role="dialog" aria-modal="true">
        <button @click="close()" class="icon-btn absolute right-4 top-4 text-white hover:bg-white/10" aria-label="Close"><x-ui-icon name="x" class="h-7 w-7"/></button>
        <button @click="prev()" class="icon-btn absolute left-2 top-1/2 text-white hover:bg-white/10" aria-label="Previous"><x-ui-icon name="chevron-left" class="h-8 w-8"/></button>
        <img :src="index !== null ? images[index].src : ''" alt="" class="max-h-[80vh] max-w-full rounded">
        <p class="mt-3 text-center text-white/80" x-text="index !== null ? images[index].caption : ''"></p>
        <button @click="next()" class="icon-btn absolute right-2 top-1/2 text-white hover:bg-white/10" aria-label="Next"><x-ui-icon name="chevron-right" class="h-8 w-8"/></button>
    </div>

    @if ($more->isNotEmpty())
        <section class="mt-12">
            <x-section-heading :title="t('আরও গ্যালারি', 'More galleries')" :url="lroute('galleries.index')"/>
            <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                @foreach ($more as $g)
                    <a href="{{ $g->url() }}" class="group"><img src="{{ $g->coverUrl() }}" alt="" class="aspect-[4/3] w-full rounded-lg object-cover" loading="lazy"><span class="mt-2 block text-sm font-semibold group-hover:text-brand">{{ $g->title }}</span></a>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
