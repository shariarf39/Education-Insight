@extends('layouts.public')

@section('content')
<div class="container mt-8">
    <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
        <div>
            <h1 class="text-3xl font-bold">{{ t('আর্কাইভ', 'Archive') }}</h1>
            <p class="mt-1 text-ink-500">{{ local_date($day) }}</p>
        </div>
        <form x-data class="flex flex-wrap items-center gap-2" @submit.prevent="window.location = '{{ rtrim(lroute('archive'), '/') }}/' + $refs.d.value + ($refs.c.value ? '?category=' + $refs.c.value : '')">
            <a href="{{ lroute('archive', $day->copy()->subDay()->toDateString()) }}" class="icon-btn ring-1 ring-ink-200" aria-label="Previous day"><x-ui-icon name="chevron-left"/></a>
            <label for="ad" class="sr-only">Date</label>
            <input id="ad" x-ref="d" type="date" value="{{ $day->toDateString() }}" max="{{ today()->toDateString() }}" class="input min-h-[44px] w-auto">
            <label for="ac" class="sr-only">Category</label>
            <select id="ac" x-ref="c" class="input min-h-[44px] w-auto"><option value="">{{ t('সব বিভাগ', 'All sections') }}</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach
            </select>
            <button class="btn-primary">{{ t('দেখুন', 'Go') }}</button>
            @if ($day->lt(today()))<a href="{{ lroute('archive', $day->copy()->addDay()->toDateString()) }}" class="icon-btn ring-1 ring-ink-200" aria-label="Next day"><x-ui-icon name="chevron-right"/></a>@endif
        </form>
    </div>

    <div class="card mt-6 divide-y divide-ink-200 px-5 dark:divide-slate-800">
        @forelse ($posts as $post)
            <x-post-card :post="$post" variant="list" heading-tag="h2"/>
        @empty
            <p class="py-16 text-center text-ink-500">{{ t('এই তারিখে কোনো খবর প্রকাশিত হয়নি।', 'No news published on this date.') }}</p>
        @endforelse
    </div>
    <div class="mt-8">{{ $posts->links() }}</div>
</div>
@endsection
