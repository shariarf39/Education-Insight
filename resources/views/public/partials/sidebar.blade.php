@php($mostRead ??= app(\App\Services\HomepageService::class)->mostRead(7, 6))
<aside class="space-y-6">
    <x-ad position="sidebar"/>
    <div class="card p-5">
        <x-section-heading :title="t('সর্বাধিক পঠিত', 'Most read')" tag="h2"/>
        <ol class="divide-y divide-ink-200 dark:divide-slate-800">
            @foreach ($mostRead as $p)
                <li class="flex gap-3 py-3">
                    <span class="w-7 shrink-0 text-2xl font-bold leading-none text-ink-200 dark:text-slate-700">{{ bn($loop->iteration) }}</span>
                    <a href="{{ $p->url() }}" class="headline-link font-semibold leading-snug {{ $p->titleColorClass() }}"{{ $p->titleColorStyle() }}>{{ $p->title }}</a>
                </li>
            @endforeach
        </ol>
    </div>
    <x-ad position="sidebar_2" class="sticky top-28"/>
</aside>
