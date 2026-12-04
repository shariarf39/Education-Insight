@php($lead = $data['lead'] ?? null)
@if ($lead)
<section class="container mt-6" aria-label="{{ t('প্রধান খবর', 'Top stories') }}">
    <div class="grid gap-6 lg:grid-cols-12">
        <div class="lg:col-span-7">
            <x-post-card :post="$lead" variant="lead" heading-tag="h2" eager/>
        </div>
        <div class="grid grid-cols-1 gap-x-5 gap-y-2 sm:grid-cols-2 lg:col-span-5 lg:grid-cols-2">
            @foreach ($data['others']->take(4) as $post)
                <x-post-card :post="$post" heading-tag="h2" :eager="$loop->index < 2"/>
            @endforeach
        </div>
    </div>

    @if (($data['trending'] ?? collect())->isNotEmpty())
        <div class="mt-6 flex items-center gap-3 overflow-x-auto rounded-xl bg-white p-3 ring-1 ring-ink-200 dark:bg-slate-900 dark:ring-slate-800">
            <span class="badge shrink-0 bg-teal text-white">{{ t('আলোচিত', 'Trending') }}</span>
            @foreach ($data['trending'] as $t)
                <a href="{{ $t->url() }}" class="shrink-0 whitespace-nowrap text-sm font-medium hover:text-brand">#{{ \Illuminate\Support\Str::limit($t->title, 45) }}</a>
            @endforeach
        </div>
    @endif
</section>
@endif
