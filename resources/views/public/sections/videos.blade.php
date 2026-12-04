@if ($data['videos']->isNotEmpty())
<section class="mt-10 bg-ink py-10 text-white dark:bg-black">
    <div class="container" x-data="carousel">
        <div class="mb-5 flex items-center justify-between border-b border-white/15 pb-2">
            <h2 class="section-title !text-white before:!bg-accent"><a href="{{ lroute('videos.index') }}">{{ tr_field($section, 'title') ?: t('ভিডিও', 'Videos') }}</a></h2>
            <div class="flex gap-1">
                <button @click="scroll(-1)" class="icon-btn text-white hover:bg-white/10" aria-label="Previous"><x-ui-icon name="chevron-left"/></button>
                <button @click="scroll(1)" class="icon-btn text-white hover:bg-white/10" aria-label="Next"><x-ui-icon name="chevron-right"/></button>
            </div>
        </div>
        <div x-ref="track" class="flex snap-x snap-mandatory gap-5 overflow-x-auto scroll-smooth pb-2 [scrollbar-width:none]">
            @foreach ($data['videos'] as $video)
                <a href="{{ $video->url() }}" class="group w-72 shrink-0 snap-start md:w-80">
                    <div class="relative aspect-video overflow-hidden rounded-lg bg-white/10">
                        <img src="{{ $video->thumbnail() }}" alt="{{ $video->title }}" class="img-cover" loading="lazy" width="480" height="360">
                        <span class="absolute inset-0 flex items-center justify-center"><span class="rounded-full bg-accent p-3 shadow-lg transition group-hover:scale-110"><x-ui-icon name="play" class="h-5 w-5"/></span></span>
                    </div>
                    <h3 class="mt-3 line-clamp-2 font-semibold leading-snug group-hover:text-sky-300">{{ $video->title }}</h3>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif
