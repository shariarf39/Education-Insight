@if ($data['routines']->isNotEmpty())
<section class="container mt-10">
    <x-section-heading :title="tr_field($section, 'title') ?: t('ক্লাস ও পরীক্ষার রুটিন', 'Class & Exam Routines')" :url="lroute('routines.index')"/>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($data['routines'] as $routine)
            <a href="{{ $routine->pdfUrl() ?: '#' }}" target="_blank" rel="noopener" class="card group flex items-center gap-3 p-4 transition hover:ring-brand">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand dark:bg-slate-800 dark:text-sky-300"><x-ui-icon name="calendar"/></span>
                <span class="min-w-0">
                    <span class="block font-semibold leading-snug group-hover:text-brand">{{ $routine->title }}</span>
                    <span class="text-xs text-ink-500">{{ $routine->routine_type === 'exam' ? t('পরীক্ষার রুটিন', 'Exam routine') : t('ক্লাস রুটিন', 'Class routine') }} · {{ t('ডাউনলোড', 'Download') }}</span>
                </span>
            </a>
        @endforeach
    </div>
</section>
@endif
