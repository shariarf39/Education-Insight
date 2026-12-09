<section class="container mt-10">
    <div class="grid gap-6 lg:grid-cols-12">
        {{-- Latest (live updating) --}}
        <div class="lg:col-span-8">
            <div class="card p-5" x-data="latestNews('{{ route('ajax.latest') }}')">
                <x-section-heading :title="tr_field($section, 'title') ?: t('সর্বশেষ', 'Latest')" :url="lroute('archive')">
                    <span class="ml-auto mr-3 flex items-center gap-1.5 text-xs font-semibold text-accent"><span class="h-2 w-2 animate-pulse rounded-full bg-accent"></span>{{ t('লাইভ আপডেট', 'Live') }}</span>
                </x-section-heading>
                <div class="grid gap-x-6 md:grid-cols-2">
                    <div class="divide-y divide-ink-200 dark:divide-slate-800">
                        @foreach ($data['latest']->take(ceil($data['latest']->count() / 2)) as $post)
                            <x-post-card :post="$post" variant="compact"/>
                        @endforeach
                    </div>
                    <ol class="divide-y divide-ink-200 dark:divide-slate-800" x-show="items === null">
                        @foreach ($data['latest']->skip(ceil($data['latest']->count() / 2)) as $post)
                            <li class="flex gap-3 py-3"><span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-brand"></span>
                                <div><a href="{{ $post->url() }}" class="headline-link font-semibold leading-snug {{ $post->titleColorClass() }}"{{ $post->titleColorStyle() }}>{{ $post->title }}</a>
                                <p class="text-xs text-ink-500">{{ ago($post->published_at) }}</p></div></li>
                        @endforeach
                    </ol>
                    <ol class="divide-y divide-ink-200 dark:divide-slate-800" x-show="items !== null" x-cloak>
                        <template x-for="item in (items || []).slice(0, {{ (int) floor($data['latest']->count() / 2) ?: 5 }})" :key="item.id">
                            <li class="flex gap-3 py-3"><span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-brand"></span>
                                <div><a :href="item.url" class="headline-link font-semibold leading-snug" x-text="item.title"></a><p class="text-xs text-ink-500" x-text="item.time"></p></div></li>
                        </template>
                    </ol>
                </div>
            </div>
        </div>

        {{-- Most read tabs --}}
        <aside class="lg:col-span-4" x-data="{ tab: 'today' }">
            <div class="card p-5">
                <div class="mb-3 flex gap-1 rounded-lg bg-ink-50 p-1 dark:bg-slate-800" role="tablist">
                    <button role="tab" class="flex-1 rounded-md py-2 text-sm font-semibold" :class="tab === 'today' ? 'bg-white shadow text-brand dark:bg-slate-900 dark:text-sky-300' : 'text-ink-500'" @click="tab = 'today'" :aria-selected="tab === 'today'">{{ t('আজ সর্বাধিক পঠিত', 'Most read today') }}</button>
                    <button role="tab" class="flex-1 rounded-md py-2 text-sm font-semibold" :class="tab === 'week' ? 'bg-white shadow text-brand dark:bg-slate-900 dark:text-sky-300' : 'text-ink-500'" @click="tab = 'week'" :aria-selected="tab === 'week'">{{ t('এই সপ্তাহে', 'This week') }}</button>
                </div>
                @foreach (['today' => $data['popular_today'], 'week' => $data['popular_week']] as $key => $list)
                    <ol x-show="tab === '{{ $key }}'" @if($key === 'week') x-cloak @endif class="divide-y divide-ink-200 dark:divide-slate-800">
                        @foreach ($list as $post)
                            <li class="flex gap-3 py-3">
                                <span class="w-8 shrink-0 text-3xl font-bold leading-none text-ink-200 dark:text-slate-700">{{ bn($loop->iteration) }}</span>
                                <a href="{{ $post->url() }}" class="headline-link font-semibold leading-snug {{ $post->titleColorClass() }}"{{ $post->titleColorStyle() }}>{{ $post->title }}</a>
                            </li>
                        @endforeach
                    </ol>
                @endforeach
            </div>
            <x-ad position="sidebar" class="mt-6"/>
        </aside>
    </div>
</section>
