<section class="container mt-10">
    <x-section-heading :title="tr_field($section, 'title') ?: t('চাকরির খবর', 'Job Circulars')" :url="lroute('jobs.index')"/>
    <div class="grid gap-6 lg:grid-cols-12">
        <div class="grid gap-4 sm:grid-cols-2 lg:col-span-8">
            @foreach ($data['jobs'] as $job)
                @include('public.partials.job-card', ['job' => $job])
            @endforeach
        </div>
        <div class="divide-y divide-ink-200 lg:col-span-4 dark:divide-slate-800">
            @foreach ($data['posts'] as $post)<x-post-card :post="$post" variant="compact"/>@endforeach
        </div>
    </div>
</section>
