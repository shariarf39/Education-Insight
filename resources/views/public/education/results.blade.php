@extends('layouts.public')

@section('content')
<div class="container mt-8">
    <h1 class="section-title text-3xl">{{ t('পরীক্ষা ও ফলাফল', 'Exams & Results') }}</h1>
    <div class="mt-5 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-6">
        @foreach ($links as $link)
            <a href="{{ $link['url'] }}" target="_blank" rel="noopener nofollow" class="flex min-h-[48px] items-center justify-center rounded-lg bg-teal px-2 text-center text-sm font-semibold text-white hover:opacity-90">{{ $link['label'] }}</a>
        @endforeach
    </div>
    <div class="mt-5 flex gap-2 overflow-x-auto pb-1">
        <a href="{{ lroute('results.index') }}" class="shrink-0 rounded-full px-4 py-2 text-sm font-medium {{ ! request('exam') ? 'bg-brand text-white' : 'bg-white ring-1 ring-ink-200 dark:bg-slate-900' }}">{{ t('সব', 'All') }}</a>
        @foreach (\App\Models\Result::EXAMS as $key => $label)
            <a href="{{ lroute('results.index') }}?exam={{ $key }}" class="shrink-0 rounded-full px-4 py-2 text-sm font-medium {{ request('exam') === $key ? 'bg-brand text-white' : 'bg-white ring-1 ring-ink-200 dark:bg-slate-900' }}">{{ $label }}</a>
        @endforeach
    </div>
    <div class="mt-6 overflow-x-auto">
        <table class="card w-full min-w-[640px] text-left text-sm">
            <thead class="bg-ink-50 text-ink-500 dark:bg-slate-800">
                <tr><th class="p-3">{{ t('পরীক্ষা', 'Exam') }}</th><th class="p-3">{{ t('শিরোনাম', 'Title') }}</th><th class="p-3">{{ t('তারিখ', 'Date') }}</th><th class="p-3">{{ t('পাসের হার', 'Pass rate') }}</th><th class="p-3">{{ t('জিপিএ-৫', 'GPA-5') }}</th><th class="p-3"></th></tr>
            </thead>
            <tbody class="divide-y divide-ink-200 dark:divide-slate-800">
                @forelse ($results as $r)
                    <tr>
                        <td class="p-3"><span class="badge-teal">{{ \App\Models\Result::EXAMS[$r->exam] ?? $r->exam }}</span></td>
                        <td class="p-3 font-semibold"><a href="{{ $r->url() }}" class="headline-link">{{ $r->title }}</a></td>
                        <td class="p-3 whitespace-nowrap">{{ local_date($r->result_date) }}</td>
                        <td class="p-3">{{ $r->pass_rate ? bn($r->pass_rate).'%' : '—' }}</td>
                        <td class="p-3">{{ $r->gpa5_count ? bn(number_format($r->gpa5_count)) : '—' }}</td>
                        <td class="p-3">@if($r->official_link)<a href="{{ $r->official_link }}" target="_blank" rel="noopener nofollow" class="text-brand underline">{{ t('ফল দেখুন', 'View') }}</a>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-10 text-center text-ink-500">{{ t('কোনো ফলাফল নেই।', 'No results.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-8">{{ $results->links() }}</div>
</div>
@endsection
