@extends('layouts.public')

@section('content')
<div class="container mt-8">
    <h1 class="text-3xl font-bold">{{ t('অনুসন্ধান', 'Search') }}</h1>
    <form action="{{ lroute('search') }}" method="get" class="card mt-4 grid gap-3 p-4 md:grid-cols-12" role="search">
        <div class="md:col-span-4"><label for="sq" class="sr-only">Query</label><input id="sq" type="search" name="q" value="{{ $q }}" class="input min-h-[44px]" placeholder="{{ t('কী খুঁজছেন?', 'What are you looking for?') }}"></div>
        <div class="md:col-span-2"><label for="scat" class="sr-only">Category</label>
            <select id="scat" name="category" class="input min-h-[44px]"><option value="">{{ t('সব বিভাগ', 'All sections') }}</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(($filters['category'] ?? null) == $c->id)>{{ $c->name }}</option>@endforeach
            </select></div>
        <div class="md:col-span-2"><label for="srep" class="sr-only">Reporter</label>
            <select id="srep" name="reporter" class="input min-h-[44px]"><option value="">{{ t('সব প্রতিবেদক', 'All reporters') }}</option>
                @foreach ($reporters as $r)<option value="{{ $r->id }}" @selected(($filters['reporter'] ?? null) == $r->id)>{{ $r->displayName() }}</option>@endforeach
            </select></div>
        <div class="md:col-span-1"><label for="sfrom" class="sr-only">From</label><input id="sfrom" type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="input min-h-[44px]"></div>
        <div class="md:col-span-1"><label for="sto" class="sr-only">To</label><input id="sto" type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="input min-h-[44px]"></div>
        <button class="btn-primary md:col-span-2"><x-ui-icon name="search"/>{{ t('খুঁজুন', 'Search') }}</button>
    </form>

    @if ($posts)
        <p class="mt-6 text-sm text-ink-500">{{ t('মোট', 'Total') }} {{ bn($posts->total()) }} {{ t('টি ফলাফল', 'results') }}@if($q) — “{{ $q }}”@endif</p>
        <div class="mt-2 grid gap-8 lg:grid-cols-12">
            <div class="card divide-y divide-ink-200 px-5 lg:col-span-8 dark:divide-slate-800">
                @forelse ($posts as $post)
                    <x-post-card :post="$post" variant="list" excerpt heading-tag="h2"/>
                @empty
                    <p class="py-16 text-center text-ink-500">{{ t('কোনো ফলাফল পাওয়া যায়নি।', 'No results found.') }}</p>
                @endforelse
            </div>
            <div class="lg:col-span-4">@include('public.partials.sidebar')</div>
        </div>
        <div class="mt-8">{{ $posts->links() }}</div>
    @endif
</div>
@endsection
