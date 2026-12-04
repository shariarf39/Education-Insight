@extends('layouts.public')

@section('content')
<div class="container mt-8">
    <h1 class="section-title text-3xl">{{ t('ক্লাস ও পরীক্ষার রুটিন', 'Class & exam routines') }}</h1>
    <ul class="card mt-6 divide-y divide-ink-200 px-5 dark:divide-slate-800">
        @forelse ($routines as $routine)
            <li class="flex items-center gap-4 py-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand dark:bg-slate-800"><x-ui-icon name="calendar"/></span>
                <div class="flex-1">
                    <p class="font-semibold">{{ $routine->title }}</p>
                    <p class="text-xs text-ink-500">{{ $routine->routine_type === 'exam' ? t('পরীক্ষার রুটিন', 'Exam routine') : t('ক্লাস রুটিন', 'Class routine') }}@if($routine->year) · {{ bn($routine->year) }}@endif · {{ local_date($routine->published_date) }}</p>
                </div>
                @if ($routine->pdfUrl())<a href="{{ $routine->pdfUrl() }}" target="_blank" rel="noopener" class="btn-primary !min-h-[40px]"><x-ui-icon name="download"/>{{ t('ডাউনলোড', 'Download') }}</a>@endif
            </li>
        @empty
            <li class="py-10 text-center text-ink-500">{{ t('কোনো রুটিন নেই।', 'No routines.') }}</li>
        @endforelse
    </ul>
    <div class="mt-8">{{ $routines->links() }}</div>
</div>
@endsection
