@extends('layouts.public')

@section('content')
<div class="container mt-8">
    <h1 class="section-title text-3xl">{{ t('নোটিশ বোর্ড', 'Notice board') }}</h1>
    <div class="mt-4 flex gap-2 overflow-x-auto pb-1">
        <a href="{{ lroute('notices.index') }}" class="shrink-0 rounded-full px-4 py-2 text-sm font-medium {{ ! request('type') ? 'bg-brand text-white' : 'bg-white ring-1 ring-ink-200 dark:bg-slate-900 dark:ring-slate-700' }}">{{ t('সব', 'All') }}</a>
        @foreach (\App\Models\Notice::TYPES as $key => $label)
            <a href="{{ lroute('notices.index') }}?type={{ $key }}" class="shrink-0 rounded-full px-4 py-2 text-sm font-medium {{ request('type') === $key ? 'bg-brand text-white' : 'bg-white ring-1 ring-ink-200 dark:bg-slate-900 dark:ring-slate-700' }}">{{ $label }}</a>
        @endforeach
    </div>
    <div class="mt-6 grid gap-8 lg:grid-cols-12">
        <ul class="card divide-y divide-ink-200 px-5 lg:col-span-8 dark:divide-slate-800">
            @forelse ($notices as $notice)
                @include('public.partials.notice-row', ['notice' => $notice])
            @empty
                <li class="py-10 text-center text-ink-500">{{ t('কোনো নোটিশ নেই।', 'No notices.') }}</li>
            @endforelse
        </ul>
        <div class="lg:col-span-4">@include('public.partials.sidebar')</div>
    </div>
    <div class="mt-8">{{ $notices->links() }}</div>
</div>
@endsection
