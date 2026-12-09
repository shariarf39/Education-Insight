@extends('layouts.public')

@php
    $bookmarked = auth()->check() && auth()->user()->bookmarks()->where('post_id', $post->id)->exists();
    $paragraphAd = max(1, (int) setting('in_article_ad_after', 3));
    // Insert an in-article ad after paragraph N.
    $body = (string) $post->body;
    $parts = preg_split('~(</p>)~i', $body, -1, PREG_SPLIT_DELIM_CAPTURE);
    $adHtml = view('components.ad-inline', ['position' => 'in_article'])->render();
    $rendered = '';
    $count = 0;
    foreach ($parts as $part) {
        $rendered .= $part;
        if (strtolower($part) === '</p>' && ++$count === $paragraphAd) {
            $rendered .= $adHtml;
        }
    }
    $attachments = $post->getMedia('attachments');
    $videoId = \App\Models\Video::parseYoutubeId($post->featured_video_url);
@endphp

@section('content')
<div class="container mt-6">
    @if ($preview)
        <div class="mb-4 rounded-lg bg-amber-100 p-3 text-sm font-semibold text-amber-900">Preview — status: {{ \App\Models\Post::STATUSES[$post->status] ?? $post->status }}</div>
    @endif
    @include('public.partials.breadcrumbs')

    <div class="mt-4 grid gap-8 lg:grid-cols-12">
        <article class="lg:col-span-8" x-data="articleTools({{ $post->id }}, {{ auth()->check() ? "'".route('bookmarks.toggle', $post)."'" : 'null' }}, {{ $bookmarked ? 'true' : 'false' }})">
            <header>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($post->primaryCategory)
                        <a href="{{ $post->primaryCategory->url() }}" class="badge bg-brand text-white">{{ $post->primaryCategory->name }}</a>
                    @endif
                    @if ($post->is_live)<span class="badge-live animate-pulse">● {{ t('লাইভ', 'LIVE') }}</span>@endif
                    @if ($post->is_breaking)<span class="badge bg-accent/10 text-accent">{{ t('ব্রেকিং', 'Breaking') }}</span>@endif
                    @if ($post->is_sponsored)<span class="badge bg-amber-100 text-amber-800">{{ t('স্পন্সরড', 'Sponsored') }}</span>@endif
                </div>
                @if ($post->shoulder)<p class="mt-4 font-semibold text-accent">{{ $post->shoulder }}</p>@endif
                <h1 class="mt-2 text-3xl font-bold leading-tight text-ink md:text-4xl md:leading-tight dark:text-white {{ $post->titleColorClass() }}"{{ $post->titleColorStyle() }}>{{ $post->title }}</h1>

                {{-- Byline --}}
                <div class="mt-5 flex flex-wrap items-center justify-between gap-4 border-y border-ink-200 py-4 dark:border-slate-800">
                    <div class="flex items-center gap-3">
                        @forelse ($post->reporters as $reporter)
                            <a href="{{ $reporter->url() }}" class="flex items-center gap-2">
                                <img src="{{ $reporter->avatarUrl() }}" alt="{{ $reporter->displayName() }}" class="h-11 w-11 rounded-full object-cover" width="44" height="44" loading="lazy">
                                <span class="leading-tight">
                                    <span class="block font-semibold hover:text-brand">{{ $reporter->displayName() }}</span>
                                    <span class="text-xs text-ink-500">{{ $reporter->designation }}</span>
                                </span>
                            </a>
                        @empty
                            <span class="font-semibold">{{ t('নিজস্ব প্রতিবেদক', 'Staff Reporter') }}</span>
                        @endforelse
                    </div>
                    <div class="text-xs leading-relaxed text-ink-500">
                        @if ($post->location)<p class="flex items-center gap-1"><x-ui-icon name="map-pin" class="h-3.5 w-3.5"/>{{ $post->location }}</p>@endif
                        <p>{{ t('প্রকাশ', 'Published') }}: <time datetime="{{ $post->published_at?->toIso8601String() }}">{{ local_date($post->published_at, true) }}</time></p>
                        @if ($post->updated_at && $post->published_at && $post->updated_at->gt($post->published_at->copy()->addMinutes(5)))
                            <p>{{ t('আপডেট', 'Updated') }}: <time datetime="{{ $post->updated_at->toIso8601String() }}">{{ local_date($post->updated_at, true) }}</time></p>
                        @endif
                        <p>{{ t('পড়তে সময় লাগবে', 'Reading time') }}: {{ bn($post->reading_time) }} {{ t('মিনিট', 'min') }}</p>
                    </div>
                </div>

                {{-- Tools --}}
                <div class="no-print flex flex-wrap items-center justify-between gap-2 py-3">
                    <div class="flex items-center gap-1">
                        <button @click="smaller()" class="icon-btn" aria-label="{{ t('লেখা ছোট করুন', 'Decrease font size') }}"><span class="text-sm font-bold">অ-</span></button>
                        <button @click="bigger()" class="icon-btn" aria-label="{{ t('লেখা বড় করুন', 'Increase font size') }}"><span class="text-lg font-bold">অ+</span></button>
                        <button @click="listen()" class="icon-btn" :class="speaking && 'bg-brand text-white hover:bg-brand'" aria-label="{{ t('খবরটি শুনুন', 'Listen to article') }}"><x-ui-icon name="volume"/></button>
                        <button @click="print()" class="icon-btn" aria-label="{{ t('প্রিন্ট', 'Print') }}"><x-ui-icon name="printer"/></button>
                        <button @click="toggleBookmark()" class="icon-btn" :class="bookmarked && 'text-accent'" aria-label="{{ t('বুকমার্ক', 'Bookmark') }}"><x-ui-icon name="bookmark" ::fill="bookmarked ? 'currentColor' : 'none'"/></button>
                    </div>
                    <div class="flex items-center gap-1">
                        @foreach (['facebook' => 'bg-[#1877F2]', 'messenger' => 'bg-[#0084FF]', 'whatsapp' => 'bg-[#25D366]', 'x' => 'bg-black', 'linkedin' => 'bg-[#0A66C2]', 'telegram' => 'bg-[#229ED9]'] as $net => $bg)
                            <button @click="share('{{ $net }}')" class="inline-flex h-10 w-10 items-center justify-center rounded-full text-white {{ $bg }} transition hover:opacity-85" aria-label="Share on {{ ucfirst($net) }}">
                                <x-ui-icon :name="$net === 'x' ? 'x-social' : $net" class="h-4 w-4"/>
                            </button>
                        @endforeach
                        <button @click="copy()" class="icon-btn" aria-label="{{ t('লিংক কপি', 'Copy link') }}"><x-ui-icon name="link"/></button>
                        <span x-show="copied" x-cloak class="text-xs text-teal" role="status">{{ t('কপি হয়েছে', 'Copied') }}</span>
                    </div>
                </div>
            </header>

            {{-- Featured media --}}
            <figure class="mt-2">
                @php($fbVideo = ! $videoId && $post->featured_video_url && preg_match('~^https://(www\.|m\.)?facebook\.com/~', $post->featured_video_url) ? $post->featured_video_url : null)
                @if ($videoId)
                    <div class="aspect-video overflow-hidden rounded-xl bg-black">
                        <iframe src="https://www.youtube-nocookie.com/embed/{{ $videoId }}" title="{{ $post->title }}" class="h-full w-full" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                    </div>
                @elseif ($fbVideo)
                    <div class="aspect-video overflow-hidden rounded-xl bg-black">
                        <iframe src="https://www.facebook.com/plugins/video.php?href={{ urlencode($fbVideo) }}&show_text=false&width=820" title="{{ $post->title }}" class="h-full w-full" style="border:none;overflow:hidden" loading="lazy" allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share" allowfullscreen></iframe>
                    </div>
                @elseif ($post->getFirstMedia('featured'))
                    <img src="{{ $post->imageUrl('large') }}" srcset="{{ $post->imageSrcset() }}" sizes="(min-width:1024px) 820px, 100vw"
                         alt="{{ $post->imageAlt() }}" class="w-full rounded-xl" width="1280" height="720" fetchpriority="high">
                @endif
                @if ($post->image_caption || $post->image_credit)
                    <figcaption class="mt-2 text-sm text-ink-500">{{ $post->image_caption }}@if($post->image_credit) <span class="italic">· {{ t('ছবি', 'Photo') }}: {{ $post->image_credit }}</span>@endif</figcaption>
                @endif
            </figure>

            {{-- At a glance (key points) --}}
            @php($points = collect($post->highlights ?? [])->map(fn ($p) => is_array($p) ? ($p['point'] ?? '') : $p)->filter()->values())
            @if ($points->isNotEmpty() && (is_bn() || blank($post->body_en)))
                <aside class="mt-6 overflow-hidden rounded-2xl border border-teal/25 bg-gradient-to-br from-teal/5 to-gold/5 dark:border-teal/40 dark:from-teal/10 dark:to-transparent" aria-label="{{ t('এক নজরে', 'At a glance') }}">
                    <h2 class="flex items-center gap-2 bg-teal px-5 py-2.5 text-base font-bold text-white">
                        <x-ui-icon name="bolt" class="h-4 w-4 text-gold-light"/>{{ t('এক নজরে', 'At a glance') }}
                    </h2>
                    <ul class="space-y-2.5 px-5 py-4">
                        @foreach ($points as $point)
                            <li class="flex gap-3 leading-relaxed text-ink-700 dark:text-slate-200">
                                <span class="mt-2 h-2 w-2 shrink-0 rounded-full bg-gold"></span><span>{{ $point }}</span>
                            </li>
                        @endforeach
                    </ul>
                </aside>
            @endif

            {{-- Body --}}
            <div class="article-body mt-6" data-article-text>
                {!! $rendered !!}
            </div>

            {{-- Source & corrections --}}
            @if ($post->source_name || $post->source_url)
                <p class="mt-6 flex flex-wrap items-center gap-2 border-t border-ink-200 pt-4 text-sm text-ink-500 dark:border-slate-800">
                    <span class="font-semibold text-ink-700 dark:text-slate-300">{{ t('সূত্র', 'Source') }}:</span>
                    @if ($post->source_url)
                        <a href="{{ $post->source_url }}" target="_blank" rel="noopener nofollow" class="text-teal underline underline-offset-2 hover:text-brand">{{ $post->source_name ?: parse_url($post->source_url, PHP_URL_HOST) }} ↗</a>
                    @else
                        <span>{{ $post->source_name }}</span>
                    @endif
                </p>
            @endif
            @if ($post->correction_note)
                <div class="mt-6 rounded-xl border-l-4 border-gold bg-gold/10 px-5 py-4 text-sm" role="note">
                    <p class="font-bold text-ink dark:text-white">{{ t('সংশোধনী', 'Correction') }}
                        @if ($post->corrected_at)<span class="font-normal text-ink-500">· {{ local_date($post->corrected_at, true) }}</span>@endif
                    </p>
                    <p class="mt-1 text-ink-700 dark:text-slate-300">{{ $post->correction_note }}</p>
                </div>
            @endif

            {{-- Live blog --}}
            @if ($post->is_live)
                <section class="mt-8" x-data="liveBlog('{{ route('live.updates', $post) }}')" aria-live="polite">
                    <h2 class="mb-4 flex items-center gap-2 text-xl font-bold"><span class="h-3 w-3 animate-pulse rounded-full bg-accent"></span>{{ t('সরাসরি আপডেট', 'Live updates') }}</h2>
                    <p x-show="fresh" x-cloak class="mb-3 rounded bg-accent/10 p-2 text-sm text-accent"><span x-text="fresh"></span> {{ t('টি নতুন আপডেট', 'new update(s)') }}</p>
                    <ol class="relative space-y-6 border-l-2 border-accent/30 pl-6">
                        <template x-for="u in updates" :key="u.id">
                            <li class="relative">
                                <span class="absolute -left-[31px] top-1.5 h-4 w-4 rounded-full border-4 border-white bg-accent dark:border-slate-950"></span>
                                <p class="text-xs font-semibold text-accent"><span x-show="u.pinned">📌 </span><span x-text="u.time"></span> · <span x-text="u.ago"></span></p>
                                <h3 x-show="u.title" class="mt-1 font-bold" x-text="u.title"></h3>
                                <div class="article-body !text-base mt-1" x-html="u.body"></div>
                            </li>
                        </template>
                    </ol>
                </section>
            @endif

            {{-- Attachments --}}
            @if ($attachments->isNotEmpty())
                <section class="mt-8 rounded-xl bg-ink-50 p-5 ring-1 ring-ink-200 dark:bg-slate-900 dark:ring-slate-800">
                    <h2 class="mb-3 font-bold">{{ t('সংযুক্তি', 'Attachments') }}</h2>
                    <ul class="space-y-2">
                        @foreach ($attachments as $file)
                            <li><a href="{{ $file->getUrl() }}" target="_blank" rel="noopener" class="flex min-h-[44px] items-center gap-3 rounded-lg bg-white px-3 ring-1 ring-ink-200 hover:ring-brand dark:bg-slate-800 dark:ring-slate-700">
                                <x-ui-icon name="download" class="text-accent"/><span class="flex-1 font-medium">{{ $file->getCustomProperty('title') ?: $file->name }}</span><span class="text-xs text-ink-500">{{ $file->human_readable_size }}</span>
                            </a></li>
                        @endforeach
                    </ul>
                </section>
            @endif

            {{-- Tags --}}
            @if ($post->tags->isNotEmpty())
                <div class="mt-8 flex flex-wrap items-center gap-2">
                    <span class="text-sm font-semibold">{{ t('বিষয়', 'Topics') }}:</span>
                    @foreach ($post->tags as $tag)
                        <a href="{{ $tag->url() }}" class="rounded-full bg-white px-3 py-1.5 text-sm ring-1 ring-ink-200 hover:bg-brand hover:text-white dark:bg-slate-900 dark:ring-slate-700">#{{ $tag->name }}</a>
                    @endforeach
                </div>
            @endif

            {{-- Prev / next --}}
            <nav class="no-print mt-8 grid gap-4 sm:grid-cols-2" aria-label="{{ t('আগের ও পরের খবর', 'Previous and next') }}">
                @if ($previous)
                    <a href="{{ $previous->url() }}" class="card p-4 hover:ring-brand"><span class="text-xs text-ink-500">← {{ t('আগের খবর', 'Previous') }}</span><span class="mt-1 block line-clamp-2 font-semibold">{{ $previous->title }}</span></a>
                @endif
                @if ($next)
                    <a href="{{ $next->url() }}" class="card p-4 text-right hover:ring-brand sm:col-start-2"><span class="text-xs text-ink-500">{{ t('পরের খবর', 'Next') }} →</span><span class="mt-1 block line-clamp-2 font-semibold">{{ $next->title }}</span></a>
                @endif
            </nav>

            {{-- Comments --}}
            @if ($post->allow_comments)
                <section id="comments" class="no-print mt-10">
                    <x-section-heading :title="t('মন্তব্য', 'Comments')"/>
                    @if (setting('comments_mode') === 'facebook')
                        <div id="fb-root"></div>
                        <script async defer crossorigin="anonymous" src="https://connect.facebook.net/{{ is_bn() ? 'bn_IN' : 'en_US' }}/sdk.js#xfbml=1&version=v19.0{{ setting('facebook_app_id') ? '&appId='.setting('facebook_app_id') : '' }}"></script>
                        <div class="fb-comments" data-href="{{ $post->url() }}" data-width="100%" data-numposts="10"></div>
                    @elseif (setting('comments_mode') === 'native')
                        @include('public.partials.comments')
                    @endif
                </section>
            @endif
        </article>

        <div class="lg:col-span-4">
            @include('public.partials.sidebar')
        </div>
    </div>

    {{-- Related --}}
    @if ($related->isNotEmpty())
        <section class="mt-12">
            <x-section-heading :title="t('আরও পড়ুন', 'Read more')"/>
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($related as $item)<x-post-card :post="$item"/>@endforeach
            </div>
        </section>
    @endif
</div>
@endsection
