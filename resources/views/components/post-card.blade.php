@props(['post', 'variant' => 'grid', 'excerpt' => false, 'headingTag' => 'h3', 'eager' => false])
@php
    $url = $post->url();
    $isVideo = (bool) $post->featured_video_url;
    $loading = $eager ? 'eager' : 'lazy';
    $tcClass = $post->titleColorClass();   // optional per-post headline colour
    $tcStyle = $post->titleColorStyle();
@endphp

@switch($variant)
    @case('lead')
        <article class="group">
            <a href="{{ $url }}" class="relative block aspect-video overflow-hidden rounded-xl bg-ink-200 dark:bg-slate-800">
                <img src="{{ $post->imageUrl('large') }}" srcset="{{ $post->imageSrcset() }}" sizes="(min-width:1024px) 760px, 100vw"
                     alt="{{ $post->imageAlt() }}" class="img-cover" loading="eager" fetchpriority="high" width="1280" height="720">
                @if ($isVideo)<span class="absolute left-3 top-3 badge bg-black/70 text-white"><x-ui-icon name="play" class="h-3 w-3"/> {{ t('ভিডিও', 'Video') }}</span>@endif
                @if ($post->is_live)<span class="absolute right-3 top-3 badge-live animate-pulse">● {{ t('লাইভ', 'LIVE') }}</span>@endif
            </a>
            <div class="mt-4">
                @if ($post->shoulder)<p class="mb-1 text-sm font-semibold text-accent">{{ $post->shoulder }}</p>@endif
                <{{ $headingTag }} class="text-2xl font-bold leading-snug md:text-3xl {{ $tcClass }}"{{ $tcStyle }}><a href="{{ $url }}" class="headline-link">{{ $post->title }}</a></{{ $headingTag }}>
                <p class="mt-2 line-clamp-3 text-ink-700 dark:text-slate-300">{{ $post->excerpt }}</p>
                <p class="mt-2 text-xs text-ink-500"><time datetime="{{ $post->published_at?->toIso8601String() }}">{{ ago($post->published_at) }}</time></p>
            </div>
        </article>
        @break

    @case('overlay')
        <article class="group relative overflow-hidden rounded-xl">
            <a href="{{ $url }}" class="block aspect-[4/3] bg-ink-200 dark:bg-slate-800">
                <img src="{{ $post->imageUrl('medium') }}" alt="{{ $post->imageAlt() }}" class="img-cover" loading="{{ $loading }}" width="800" height="450">
                <span class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/20 to-transparent"></span>
                <{{ $headingTag }} class="absolute inset-x-0 bottom-0 p-4 text-lg font-bold leading-snug text-white">{{ $post->title }}</{{ $headingTag }}>
            </a>
        </article>
        @break

    @case('list')
        <article class="group flex gap-4 py-4">
            <a href="{{ $url }}" class="relative block aspect-video w-32 shrink-0 overflow-hidden rounded-lg bg-ink-200 dark:bg-slate-800 sm:w-48">
                <img src="{{ $post->imageUrl('thumb') }}" alt="{{ $post->imageAlt() }}" class="img-cover" loading="{{ $loading }}" width="400" height="225">
                @if ($isVideo)<span class="absolute inset-0 flex items-center justify-center"><span class="rounded-full bg-black/60 p-2 text-white"><x-ui-icon name="play" class="h-4 w-4"/></span></span>@endif
            </a>
            <div class="min-w-0 flex-1">
                @if ($post->primaryCategory)<a href="{{ $post->primaryCategory->url() }}" class="text-xs font-semibold text-teal">{{ $post->primaryCategory->name }}</a>@endif
                <{{ $headingTag }} class="mt-0.5 line-clamp-2 font-semibold leading-snug sm:text-lg {{ $tcClass }}"{{ $tcStyle }}><a href="{{ $url }}" class="headline-link">{{ $post->title }}</a></{{ $headingTag }}>
                @if ($excerpt)<p class="mt-1 hidden line-clamp-2 text-sm text-ink-500 sm:block">{{ $post->excerpt }}</p>@endif
                <p class="mt-1 text-xs text-ink-500"><time datetime="{{ $post->published_at?->toIso8601String() }}">{{ ago($post->published_at) }}</time></p>
            </div>
        </article>
        @break

    @case('compact')
        <article class="group flex gap-3 py-3">
            <a href="{{ $url }}" class="block aspect-[4/3] w-24 shrink-0 overflow-hidden rounded-md bg-ink-200 dark:bg-slate-800">
                <img src="{{ $post->imageUrl('thumb') }}" alt="{{ $post->imageAlt() }}" class="img-cover" loading="lazy" width="400" height="225">
            </a>
            <{{ $headingTag }} class="line-clamp-3 text-[15px] font-semibold leading-snug {{ $tcClass }}"{{ $tcStyle }}><a href="{{ $url }}" class="headline-link">{{ $post->title }}</a></{{ $headingTag }}>
        </article>
        @break

    @case('title')
        <article class="py-2.5">
            <{{ $headingTag }} class="font-semibold leading-snug {{ $tcClass }}"{{ $tcStyle }}><a href="{{ $url }}" class="headline-link">{{ $post->title }}</a></{{ $headingTag }}>
        </article>
        @break

    @default
        <article class="group flex flex-col">
            <a href="{{ $url }}" class="relative block aspect-video overflow-hidden rounded-lg bg-ink-200 dark:bg-slate-800">
                <img src="{{ $post->imageUrl('medium') }}" srcset="{{ $post->imageSrcset() }}" sizes="(min-width:1024px) 300px, (min-width:640px) 50vw, 100vw"
                     alt="{{ $post->imageAlt() }}" class="img-cover" loading="{{ $loading }}" width="800" height="450">
                @if ($isVideo)<span class="absolute inset-0 flex items-center justify-center"><span class="rounded-full bg-black/60 p-3 text-white"><x-ui-icon name="play" class="h-5 w-5"/></span></span>@endif
                @if ($post->is_live)<span class="absolute left-2 top-2 badge-live">● {{ t('লাইভ', 'LIVE') }}</span>@endif
            </a>
            <div class="mt-3 flex-1">
                <{{ $headingTag }} class="line-clamp-3 text-lg font-semibold leading-snug {{ $tcClass }}"{{ $tcStyle }}><a href="{{ $url }}" class="headline-link">{{ $post->title }}</a></{{ $headingTag }}>
                @if ($excerpt)<p class="mt-1.5 line-clamp-2 text-sm text-ink-500 dark:text-slate-400">{{ $post->excerpt }}</p>@endif
                <p class="mt-1.5 text-xs text-ink-500"><time datetime="{{ $post->published_at?->toIso8601String() }}">{{ ago($post->published_at) }}</time></p>
            </div>
        </article>
@endswitch
