{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:media="http://search.yahoo.com/mrss/" xmlns:dc="http://purl.org/dc/elements/1.1/">
<channel>
    <title>{{ $title }}</title>
    <link>{{ $link }}</link>
    <description>{{ $description }}</description>
    <language>bn-BD</language>
    <lastBuildDate>{{ now()->toRssString() }}</lastBuildDate>
    <atom:link href="{{ url()->current() }}" rel="self" type="application/rss+xml"/>
    @foreach ($posts as $post)
    <item>
        <title>{{ $post->title_bn }}</title>
        <link>{{ $post->url('bn') }}</link>
        <guid isPermaLink="true">{{ $post->url('bn') }}</guid>
        <pubDate>{{ $post->published_at->toRssString() }}</pubDate>
        @if ($post->primaryCategory)<category>{{ $post->primaryCategory->name_bn }}</category>@endif
        <description><![CDATA[{{ $post->excerpt_bn ?: $post->excerpt }}]]></description>
        <media:content url="{{ $post->imageUrl('large') }}" medium="image"/>
    </item>
    @endforeach
</channel>
</rss>
