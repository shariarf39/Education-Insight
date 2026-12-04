@php($left = $job->daysLeft())
<article class="card flex flex-col p-4">
    <div class="flex items-start justify-between gap-2">
        <span class="badge bg-brand-50 text-brand dark:bg-slate-800 dark:text-sky-300">{{ \App\Models\JobCircular::TYPES[$job->job_type] ?? $job->job_type }}</span>
        @if ($left !== null)
            @if ($left < 0)
                <span class="badge bg-ink-200 text-ink-500">{{ t('মেয়াদোত্তীর্ণ', 'Expired') }}</span>
            @elseif ($left <= 3)
                <span class="badge-live">{{ $left === 0 ? t('আজ শেষ দিন', 'Last day') : bn($left).' '.t('দিন বাকি', 'days left') }}</span>
            @else
                <span class="badge-teal">{{ bn($left).' '.t('দিন বাকি', 'days left') }}</span>
            @endif
        @endif
    </div>
    <h3 class="mt-2 font-semibold leading-snug"><a href="{{ $job->url() }}" class="headline-link">{{ $job->title }}</a></h3>
    <p class="mt-1 text-sm text-ink-500">{{ $job->organisation }}</p>
    <dl class="mt-auto grid grid-cols-2 gap-2 pt-3 text-xs">
        @if ($job->vacancies)<div><dt class="text-ink-500">{{ t('পদ সংখ্যা', 'Vacancies') }}</dt><dd class="font-semibold">{{ bn($job->vacancies) }}</dd></div>@endif
        @if ($job->deadline)<div><dt class="text-ink-500">{{ t('আবেদনের শেষ তারিখ', 'Deadline') }}</dt><dd class="font-semibold">{{ local_date($job->deadline) }}</dd></div>@endif
    </dl>
</article>
