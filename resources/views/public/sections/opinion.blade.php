@if ($data['posts']->isNotEmpty())
<section class="container mt-10">
    <x-section-heading :title="tr_field($section, 'title') ?: t('মতামত ও সাক্ষাৎকার', 'Opinion & Interviews')"/>
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($data['posts'] as $post)
            @php($writer = $post->reporters->first())
            <article class="card flex flex-col items-center p-5 text-center">
                <img src="{{ $writer?->avatarUrl() ?? $post->imageUrl('thumb') }}" alt="{{ $writer?->displayName() }}" class="h-20 w-20 rounded-full object-cover ring-4 ring-brand-50 dark:ring-slate-800" loading="lazy" width="80" height="80">
                @if ($writer)<a href="{{ $writer->url() }}" class="mt-3 text-sm font-semibold text-teal">{{ $writer->displayName() }}</a>@endif
                <h3 class="mt-2 font-serif text-lg font-bold leading-snug {{ $post->titleColorClass() }}"{{ $post->titleColorStyle() }}><a href="{{ $post->url() }}" class="headline-link">{{ $post->title }}</a></h3>
                <p class="mt-2 line-clamp-2 text-sm text-ink-500">{{ $post->excerpt }}</p>
            </article>
        @endforeach
    </div>
</section>
@endif
