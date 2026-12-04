<section class="container mt-10">
    <div class="overflow-hidden rounded-2xl bg-gradient-to-br from-teal/10 via-white to-brand/5 ring-1 ring-teal/20 dark:from-teal/10 dark:via-slate-900 dark:to-slate-900">
        <div class="p-5 md:p-6">
            <x-section-heading :title="tr_field($section, 'title') ?: t('পরীক্ষা ও ফলাফল কর্নার', 'Exam & Result Corner')" :url="lroute('results.index')" class="!border-teal/30"/>
            <div class="grid gap-6 lg:grid-cols-12">
                <div class="lg:col-span-4">
                    <h3 class="mb-3 flex items-center gap-2 font-bold text-teal"><x-ui-icon name="graduation"/>{{ t('ফলাফল দেখুন', 'Check results') }}</h3>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach ($data['links'] as $link)
                            <a href="{{ $link['url'] }}" target="_blank" rel="noopener nofollow" class="flex min-h-[44px] items-center justify-center rounded-lg bg-white px-2 py-2 text-center text-sm font-semibold text-teal ring-1 ring-teal/30 transition hover:bg-teal hover:text-white dark:bg-slate-800">{{ $link['label'] }}</a>
                        @endforeach
                    </div>
                </div>
                <div class="lg:col-span-4">
                    <h3 class="mb-2 font-bold">{{ t('সাম্প্রতিক ফলাফল', 'Recent results') }}</h3>
                    <ul class="divide-y divide-ink-200 dark:divide-slate-800">
                        @foreach ($data['results'] as $result)
                            <li class="py-2.5">
                                <span class="badge-teal mr-1">{{ \App\Models\Result::EXAMS[$result->exam] ?? $result->exam }}</span>
                                <a href="{{ $result->url() }}" class="headline-link font-semibold">{{ $result->title }}</a>
                                <p class="mt-0.5 text-xs text-ink-500">{{ local_date($result->result_date) }}@if($result->pass_rate) · {{ t('পাসের হার', 'Pass rate') }} {{ bn($result->pass_rate) }}%@endif</p>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <div class="lg:col-span-4">
                    <div class="divide-y divide-ink-200 dark:divide-slate-800">
                        @foreach ($data['posts'] as $post)<x-post-card :post="$post" variant="compact"/>@endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
