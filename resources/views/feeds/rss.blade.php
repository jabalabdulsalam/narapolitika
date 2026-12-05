<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:dc="http://purl.org/dc/elements/1.1/">
    <channel>
        <title>{{ $site->name }}</title>
        <link>{{ route('home') }}</link>
        <description>{{ $site->tagline ?: "Berita terkini dari {$site->name}" }}</description>
        <language>id</language>
        <atom:link href="{{ route('feed') }}" rel="self" type="application/rss+xml"/>
@if ($articles->isNotEmpty())
        <lastBuildDate>{{ $articles->first()->published_at->toRssString() }}</lastBuildDate>
@endif
@foreach ($articles as $article)
        <item>
            <title>{{ $article->title }}</title>
            <link>{{ route('articles.show', $article->slug) }}</link>
            <guid isPermaLink="false">{{ route('home') }}/?p={{ $article->id }}</guid>
            <pubDate>{{ $article->published_at->toRssString() }}</pubDate>
@if ($article->author)
            <dc:creator>{{ $article->author->name }}</dc:creator>
@endif
@if ($article->category)
            <category>{{ $article->category->name }}</category>
@endif
            <description>{{ Str::limit(trim(html_entity_decode(strip_tags($article->excerpt ?: $article->content), ENT_QUOTES | ENT_HTML5)), 300) }}</description>
        </item>
@endforeach
    </channel>
</rss>
