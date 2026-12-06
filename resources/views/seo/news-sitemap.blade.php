{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
@foreach ($posts as $post)
    <url>
        <loc>{{ $post->url('bn') }}</loc>
        <news:news>
            <news:publication>
                <news:name>{{ setting('site_name_bn') }}</news:name>
                <news:language>bn</news:language>
            </news:publication>
            <news:publication_date>{{ $post->published_at->toIso8601String() }}</news:publication_date>
            <news:title>{{ $post->title_bn }}</news:title>
            @if ($post->tags->isNotEmpty())<news:keywords>{{ $post->tags->pluck('name_bn')->implode(', ') }}</news:keywords>@endif
        </news:news>
        @if ($post->getFirstMediaUrl('featured'))
        <image:image><image:loc>{{ $post->getFirstMedia('featured')->getAvailableUrl(['large']) }}</image:loc></image:image>
        @endif
    </url>
@endforeach
</urlset>
