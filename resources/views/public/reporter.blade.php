@extends('layouts.public')

@section('content')
<div class="border-b border-ink-200 bg-white dark:border-slate-800 dark:bg-slate-900">
    <div class="container flex flex-col items-center gap-6 py-10 text-center md:flex-row md:text-left">
        <img src="{{ $reporter->avatarUrl() }}" alt="{{ $reporter->displayName() }}" class="h-32 w-32 rounded-full object-cover ring-4 ring-brand-50 dark:ring-slate-800" width="128" height="128">
        <div>
            <h1 class="text-3xl font-bold">{{ $reporter->displayName() }}</h1>
            @if ($reporter->designation)<p class="mt-1 font-semibold text-teal">{{ $reporter->designation }}</p>@endif
            @if ($reporter->bio)<p class="mt-3 max-w-2xl text-ink-500">{{ $reporter->bio }}</p>@endif
            <div class="mt-3 flex justify-center gap-2 md:justify-start">
                @foreach ((array) $reporter->social_links as $network => $url)
                    @if ($url)<a href="{{ $url }}" target="_blank" rel="noopener me" class="icon-btn ring-1 ring-ink-200" aria-label="{{ ucfirst($network) }}"><x-ui-icon :name="$network === 'twitter' ? 'x-social' : $network"/></a>@endif
                @endforeach
            </div>
            <p class="mt-3 text-sm text-ink-500">{{ t('প্রকাশিত খবর', 'Published stories') }}: {{ bn($posts->total()) }}</p>
        </div>
    </div>
</div>
<div class="container mt-8 grid gap-8 lg:grid-cols-12">
    <div class="lg:col-span-8">
        <div class="grid gap-6 sm:grid-cols-2">
            @foreach ($posts as $post)<x-post-card :post="$post" excerpt heading-tag="h2"/>@endforeach
        </div>
        <div class="mt-8">{{ $posts->links() }}</div>
    </div>
    <div class="lg:col-span-4">@include('public.partials.sidebar')</div>
</div>
@endsection
