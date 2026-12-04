{{-- Breeze's authenticated pages (e.g. profile) rendered inside the public site layout. --}}
@extends('layouts.public', ['seo' => \App\Support\Seo::make(['title' => t('প্রোফাইল', 'Profile'), 'noindex' => true])])

@section('content')
    <div class="container mt-8 max-w-4xl">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            @isset($header)
                <div class="[&_h2]:text-3xl [&_h2]:font-bold [&_h2]:text-ink dark:[&_h2]:text-white">{{ $header }}</div>
            @endisset
            <a href="{{ route('dashboard') }}" class="btn-ghost ring-1 ring-ink-200 dark:ring-slate-700"><x-ui-icon name="chevron-left" class="h-4 w-4"/>{{ t('আমার অ্যাকাউন্ট', 'My account') }}</a>
        </div>
        <div class="[&_.bg-white]:rounded-2xl [&_.bg-white]:ring-1 [&_.bg-white]:ring-ink-200/70 dark:[&_.bg-white]:bg-slate-900 dark:[&_.bg-white]:ring-slate-800 [&_.max-w-7xl]:max-w-none [&_.max-w-7xl]:px-0 [&_.py-12]:py-0">
            {{ $slot }}
        </div>
    </div>
@endsection
