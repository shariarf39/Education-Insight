<section class="container mt-10">
    <div class="grid gap-6 lg:grid-cols-12">
        <div class="card p-5 lg:col-span-8">
            <x-section-heading :title="tr_field($section, 'title') ?: t('নোটিশ বোর্ড', 'Notice Board')" :url="lroute('notices.index')"/>
            <ul class="divide-y divide-ink-200 dark:divide-slate-800">
                @foreach ($data['notices'] as $notice)
                    @include('public.partials.notice-row', ['notice' => $notice])
                @endforeach
            </ul>
        </div>
        <div class="lg:col-span-4"><x-ad position="between_sections" class="sticky top-24"/></div>
    </div>
</section>
