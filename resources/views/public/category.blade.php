@extends('layouts.public')

@section('content')
    {{-- Hero --}}
    <div class="border-b border-ink-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <div class="container py-6">
            @include('public.partials.breadcrumbs')
            <h1 class="mt-3 flex items-center gap-3 text-3xl font-bold md:text-4xl">
                <span class="inline-block h-8 w-2 rounded-full" style="background: {{ $category->color ?: 'rgb(var(--c-primary))' }}"></span>{{ $category->name }}
            </h1>
            @if ($category->description)<p class="mt-2 max-w-3xl text-ink-500">{{ $category->description }}</p>@endif

            @if ($parent->children->isNotEmpty())
                <div class="mt-4 flex gap-2 overflow-x-auto pb-1">
                    <a href="{{ $parent->url() }}" class="shrink-0 rounded-full px-4 py-2 text-sm font-medium {{ $category->id === $parent->id ? 'bg-brand text-white' : 'bg-ink-50 ring-1 ring-ink-200 hover:text-brand dark:bg-slate-800 dark:ring-slate-700' }}">{{ t('সব', 'All') }}</a>
                    @foreach ($parent->children as $child)
                        <a href="{{ $child->url() }}" class="shrink-0 rounded-full px-4 py-2 text-sm font-medium {{ $category->id === $child->id ? 'bg-brand text-white' : 'bg-ink-50 ring-1 ring-ink-200 hover:text-brand dark:bg-slate-800 dark:ring-slate-700' }}">{{ $child->name }}</a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="container mt-6 grid gap-8 lg:grid-cols-12">
        <div class="lg:col-span-8">
            @if ($lead)
                <div class="mb-8"><x-post-card :post="$lead" variant="lead" heading-tag="h2" excerpt/></div>
            @endif

            <div class="mb-4 flex items-center justify-between">
                <h2 class="section-title text-lg">{{ t('সর্বশেষ', 'Latest') }}</h2>
                <div class="flex rounded-lg ring-1 ring-ink-200 dark:ring-slate-700" role="group" aria-label="View">
                    <a href="{{ request()->fullUrlWithQuery(['view' => 'grid']) }}" class="icon-btn rounded-none rounded-l-lg {{ $layout === 'grid' ? 'bg-brand text-white hover:bg-brand' : '' }}" aria-label="Grid" aria-pressed="{{ $layout === 'grid' ? 'true' : 'false' }}"><x-ui-icon name="grid"/></a>
                    <a href="{{ request()->fullUrlWithQuery(['view' => 'list']) }}" class="icon-btn rounded-none rounded-r-lg {{ $layout === 'list' ? 'bg-brand text-white hover:bg-brand' : '' }}" aria-label="List" aria-pressed="{{ $layout === 'list' ? 'true' : 'false' }}"><x-ui-icon name="list"/></a>
                </div>
            </div>

            @php($infinite = setting('pagination_style') === 'infinite')
            <div @if($infinite) x-data="infiniteScroll('{{ $posts->nextPageUrl() ? route('ajax.category.more', ['category' => $category->id, 'page' => 2, 'view' => $layout, 'lang' => app()->getLocale()]) : '' }}')" @endif>
                <div x-ref="list" class="{{ $layout === 'list' ? 'card divide-y divide-ink-200 px-5 dark:divide-slate-800' : 'grid gap-6 sm:grid-cols-2' }}">
                    @foreach ($posts as $post)
                        @if ($layout === 'list')<x-post-card :post="$post" variant="list" excerpt/>@else<x-post-card :post="$post" excerpt/>@endif
                        @if ($loop->iteration === 6)<div class="{{ $layout === 'list' ? '' : 'sm:col-span-2' }}"><x-ad position="between_sections" class="my-2"/></div>@endif
                    @endforeach
                </div>
                @if ($posts->isEmpty() && ! $lead)
                    <p class="py-16 text-center text-ink-500">{{ t('এই বিভাগে এখনো কোনো খবর নেই।', 'No news in this section yet.') }}</p>
                @endif
                @if ($infinite)
                    <div x-ref="sentinel" class="py-6 text-center"><span x-show="loading" class="text-sm text-ink-500">{{ t('লোড হচ্ছে…', 'Loading…') }}</span></div>
                    <noscript>{{ $posts->links() }}</noscript>
                @else
                    <div class="mt-8">{{ $posts->links() }}</div>
                @endif
            </div>
        </div>
        <div class="lg:col-span-4">@include('public.partials.sidebar')</div>
    </div>
@endsection
