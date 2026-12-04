@extends('layouts.public')

@section('content')
<div class="container mt-8">
    <p class="text-sm font-semibold text-teal">{{ $subheading }}</p>
    <h1 class="text-3xl font-bold">{{ $heading }}</h1>
    <div class="mt-6 grid gap-8 lg:grid-cols-12">
        <div class="lg:col-span-8">
            <div class="grid gap-6 sm:grid-cols-2">
                @forelse ($posts as $post)
                    <x-post-card :post="$post" excerpt heading-tag="h2"/>
                @empty
                    <p class="py-16 text-center text-ink-500 sm:col-span-2">{{ t('কোনো খবর পাওয়া যায়নি।', 'No news found.') }}</p>
                @endforelse
            </div>
            <div class="mt-8">{{ $posts->links() }}</div>
        </div>
        <div class="lg:col-span-4">@include('public.partials.sidebar')</div>
    </div>
</div>
@endsection
