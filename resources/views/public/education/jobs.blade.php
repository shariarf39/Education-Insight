@extends('layouts.public')

@section('content')
<div class="container mt-8">
    <h1 class="section-title text-3xl">{{ t('চাকরির খবর', 'Job circulars') }}</h1>
    <div class="mt-4 flex gap-2 overflow-x-auto pb-1">
        <a href="{{ lroute('jobs.index') }}" class="shrink-0 rounded-full px-4 py-2 text-sm font-medium {{ ! request('type') ? 'bg-brand text-white' : 'bg-white ring-1 ring-ink-200 dark:bg-slate-900' }}">{{ t('সব', 'All') }}</a>
        @foreach (\App\Models\JobCircular::TYPES as $key => $label)
            <a href="{{ lroute('jobs.index') }}?type={{ $key }}" class="shrink-0 rounded-full px-4 py-2 text-sm font-medium {{ request('type') === $key ? 'bg-brand text-white' : 'bg-white ring-1 ring-ink-200 dark:bg-slate-900' }}">{{ $label }}</a>
        @endforeach
        <a href="{{ request()->fullUrlWithQuery(['expired' => request()->boolean('expired') ? null : 1]) }}" class="ml-auto shrink-0 rounded-full px-4 py-2 text-sm ring-1 ring-ink-200">{{ request()->boolean('expired') ? t('শুধু চলমান', 'Open only') : t('মেয়াদোত্তীর্ণসহ', 'Include expired') }}</a>
    </div>
    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($jobs as $job)
            @include('public.partials.job-card', ['job' => $job])
        @empty
            <p class="py-10 text-ink-500">{{ t('কোনো চাকরির বিজ্ঞপ্তি নেই।', 'No job circulars.') }}</p>
        @endforelse
    </div>
    <div class="mt-8">{{ $jobs->links() }}</div>
</div>
@endsection
