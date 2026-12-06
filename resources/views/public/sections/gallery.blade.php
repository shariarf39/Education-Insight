@if ($data['galleries']->isNotEmpty())
<section class="container mt-10">
    <x-section-heading :title="tr_field($section, 'title') ?: t('ফটো গ্যালারি', 'Photo Gallery')" :url="lroute('galleries.index')"/>
    <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
        @foreach ($data['galleries'] as $gallery)
            <a href="{{ $gallery->url() }}" class="group relative overflow-hidden rounded-xl {{ $loop->first ? 'col-span-2 row-span-2' : '' }}">
                <div class="{{ $loop->first ? 'aspect-square md:aspect-auto md:h-full' : 'aspect-[4/3]' }} bg-ink-200 dark:bg-slate-800">
                    <img src="{{ $loop->first ? ($gallery->getFirstMedia('photos')?->getAvailableUrl(['large']) ?: $gallery->coverUrl()) : $gallery->coverUrl() }}" alt="{{ $gallery->title }}" class="img-cover" loading="lazy">
                </div>
                <span class="absolute inset-0 bg-gradient-to-t from-black/80 to-transparent"></span>
                <span class="absolute left-3 top-3 badge bg-black/60 text-white"><x-ui-icon name="photo" class="h-3.5 w-3.5"/>{{ bn($gallery->getMedia('photos')->count()) }}</span>
                <h3 class="absolute inset-x-0 bottom-0 p-3 font-semibold leading-snug text-white {{ $loop->first ? 'md:text-xl' : 'text-sm' }}">{{ $gallery->title }}</h3>
            </a>
        @endforeach
    </div>
</section>
@endif
