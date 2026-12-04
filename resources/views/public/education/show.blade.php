@extends('layouts.public')

@php
    $pdf = $item->pdfUrl();
    $indexRoute = ['notice' => 'notices.index', 'result' => 'results.index', 'job' => 'jobs.index'][$kind];
    $indexLabel = ['notice' => t('নোটিশ বোর্ড', 'Notice board'), 'result' => t('ফলাফল', 'Results'), 'job' => t('চাকরির খবর', 'Jobs')][$kind];
@endphp

@section('content')
<div class="container mt-6 grid gap-8 lg:grid-cols-12">
    <article class="lg:col-span-8">
        @include('public.partials.breadcrumbs', ['crumbs' => [['name' => t('প্রচ্ছদ', 'Home'), 'url' => lroute('home')], ['name' => $indexLabel, 'url' => lroute($indexRoute)], ['name' => $item->title, 'url' => '']]])
        <h1 class="mt-4 text-3xl font-bold leading-tight">{{ $item->title }}</h1>

        <dl class="card mt-5 grid gap-4 p-5 sm:grid-cols-2">
            @if ($kind === 'job')
                <div><dt class="text-xs text-ink-500">{{ t('প্রতিষ্ঠান', 'Organisation') }}</dt><dd class="font-semibold">{{ $item->organisation }}</dd></div>
                <div><dt class="text-xs text-ink-500">{{ t('ধরন', 'Type') }}</dt><dd class="font-semibold">{{ \App\Models\JobCircular::TYPES[$item->job_type] ?? '' }}</dd></div>
                @if ($item->vacancies)<div><dt class="text-xs text-ink-500">{{ t('পদ সংখ্যা', 'Vacancies') }}</dt><dd class="font-semibold">{{ bn($item->vacancies) }}</dd></div>@endif
                @if ($item->application_start)<div><dt class="text-xs text-ink-500">{{ t('আবেদন শুরু', 'Application starts') }}</dt><dd class="font-semibold">{{ local_date($item->application_start) }}</dd></div>@endif
                @if ($item->deadline)
                    @php($left = $item->daysLeft())
                    <div><dt class="text-xs text-ink-500">{{ t('আবেদনের শেষ তারিখ', 'Deadline') }}</dt>
                        <dd class="font-semibold">{{ local_date($item->deadline) }}
                            @if ($left >= 0)<span class="{{ $left <= 3 ? 'badge-live' : 'badge-teal' }} ml-1">{{ bn($left) }} {{ t('দিন বাকি', 'days left') }}</span>@else<span class="badge ml-1 bg-ink-200">{{ t('মেয়াদোত্তীর্ণ', 'Expired') }}</span>@endif
                        </dd></div>
                @endif
            @elseif ($kind === 'result')
                <div><dt class="text-xs text-ink-500">{{ t('পরীক্ষা', 'Exam') }}</dt><dd class="font-semibold">{{ \App\Models\Result::EXAMS[$item->exam] ?? $item->exam }} {{ bn($item->year) }}</dd></div>
                <div><dt class="text-xs text-ink-500">{{ t('প্রকাশের তারিখ', 'Published') }}</dt><dd class="font-semibold">{{ local_date($item->result_date) }}</dd></div>
                @if ($item->pass_rate)<div><dt class="text-xs text-ink-500">{{ t('পাসের হার', 'Pass rate') }}</dt><dd class="text-2xl font-bold text-teal">{{ bn($item->pass_rate) }}%</dd></div>@endif
                @if ($item->gpa5_count)<div><dt class="text-xs text-ink-500">{{ t('জিপিএ-৫', 'GPA-5') }}</dt><dd class="text-2xl font-bold text-brand">{{ bn(number_format($item->gpa5_count)) }}</dd></div>@endif
            @else
                <div><dt class="text-xs text-ink-500">{{ t('প্রতিষ্ঠান', 'Organisation') }}</dt><dd class="font-semibold">{{ $item->organisation ?: (\App\Models\Notice::TYPES[$item->notice_type] ?? '') }}</dd></div>
                <div><dt class="text-xs text-ink-500">{{ t('তারিখ', 'Date') }}</dt><dd class="font-semibold">{{ local_date($item->notice_date) }}</dd></div>
                @if ($item->deadline)<div><dt class="text-xs text-ink-500">{{ t('শেষ তারিখ', 'Deadline') }}</dt><dd class="font-semibold">{{ local_date($item->deadline) }}</dd></div>@endif
            @endif
        </dl>

        <div class="mt-5 flex flex-wrap gap-2">
            @if ($pdf)<a href="{{ $pdf }}" target="_blank" rel="noopener" class="btn-primary"><x-ui-icon name="download"/>{{ t('পিডিএফ ডাউনলোড', 'Download PDF') }}</a>@endif
            @if ($item->official_link)<a href="{{ $item->official_link }}" target="_blank" rel="noopener nofollow" class="btn-ghost ring-1 ring-ink-200">{{ t('অফিশিয়াল লিংক', 'Official link') }} ↗</a>@endif
            @if ($kind === 'job' && $item->apply_link)<a href="{{ $item->apply_link }}" target="_blank" rel="noopener nofollow" class="btn bg-teal text-white">{{ t('আবেদন করুন', 'Apply') }} ↗</a>@endif
        </div>

        @if ($item->body)<div class="article-body mt-6">{!! clean($item->body, 'news') !!}</div>@endif

        @if ($pdf && str_ends_with(strtolower($pdf), '.pdf'))
            <iframe src="{{ $pdf }}" class="mt-6 hidden h-[80vh] w-full rounded-xl ring-1 ring-ink-200 md:block" title="PDF" loading="lazy"></iframe>
        @endif
    </article>

    <aside class="lg:col-span-4">
        <div class="card p-5">
            <x-section-heading :title="t('আরও দেখুন', 'See also')" :url="lroute($indexRoute)"/>
            <ul class="divide-y divide-ink-200 dark:divide-slate-800">
                @foreach ($more as $m)<li class="py-2.5"><a href="{{ $m->url() }}" class="headline-link font-semibold leading-snug">{{ $m->title }}</a></li>@endforeach
            </ul>
        </div>
        <x-ad position="sidebar" class="mt-6"/>
    </aside>
</div>
@endsection
