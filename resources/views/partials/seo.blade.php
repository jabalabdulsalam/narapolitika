{{-- Keys match the head-key values in resources/js/public/Components/layout/Seo.tsx so client navigation replaces these tags. --}}
<title>{{ $seo->title }}</title>
<meta data-inertia="description" name="description" content="{{ $seo->description }}">
<link data-inertia="canonical" rel="canonical" href="{{ $seo->canonical }}">
@if ($seo->robots)
    <meta data-inertia="robots" name="robots" content="{{ $seo->robots }}">
@endif
<meta data-inertia="og:type" property="og:type" content="{{ $seo->type }}">
<meta data-inertia="og:site_name" property="og:site_name" content="{{ $seo->siteName }}">
<meta data-inertia="og:title" property="og:title" content="{{ $seo->title }}">
<meta data-inertia="og:description" property="og:description" content="{{ $seo->description }}">
<meta data-inertia="og:url" property="og:url" content="{{ $seo->canonical }}">
<meta data-inertia="og:locale" property="og:locale" content="id_ID">
<meta data-inertia="twitter:card" name="twitter:card" content="{{ $seo->image ? 'summary_large_image' : 'summary' }}">
<meta data-inertia="twitter:title" name="twitter:title" content="{{ $seo->title }}">
<meta data-inertia="twitter:description" name="twitter:description" content="{{ $seo->description }}">
@if ($seo->image)
    <meta data-inertia="og:image" property="og:image" content="{{ $seo->image }}">
    <meta data-inertia="twitter:image" name="twitter:image" content="{{ $seo->image }}">
@endif
@if ($seo->publishedTime)
    <meta data-inertia="article:published_time" property="article:published_time" content="{{ $seo->publishedTime }}">
@endif
@if ($seo->modifiedTime)
    <meta data-inertia="article:modified_time" property="article:modified_time" content="{{ $seo->modifiedTime }}">
@endif
@if ($seo->jsonLd !== [])
    <script data-inertia="jsonld" type="application/ld+json">{!! $seo->jsonLdScript() !!}</script>
@endif
