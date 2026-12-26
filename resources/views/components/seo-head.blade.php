@props([
    'title' => null,
    'description' => null,
    'canonical' => null,
    'image' => null,
    'type' => 'website',
    'noindex' => false,
    'keywords' => null,
    'publishedTime' => null,
    'modifiedTime' => null,
    'author' => null,
    'schemas' => [],
])

@php
    $siteName = setting('site_name') ?: (config('app.name') && config('app.name') !== 'Laravel' ? config('app.name') : 'MRShort');
    $baseUrl = rtrim(config('app.url', url('/')), '/');
    $resolvedTitle = $title ?: setting('seo_meta_title', $siteName . ' - Monetize Your Links | Highest CPM Rates');
    $resolvedDesc = $description ?: setting('seo_description', 'Turn your links into revenue. Get the highest CPM rates in the industry, instant payouts, and powerful analytics.');
    $resolvedCanonical = $canonical ?: url()->current();
    $resolvedImage = $image
        ? (str_starts_with($image, 'http://') || str_starts_with($image, 'https://') ? $image : url($image))
        : (setting('seo_og_image') ? url(setting('seo_og_image')) : asset('images/blog-assets/mrshort-homepage.svg'));

    $defaultOrgSchema = [
        '@type' => 'Organization',
        '@id' => $baseUrl . '/#organization',
        'name' => $siteName,
        'url' => $baseUrl,
        'logo' => $resolvedImage,
    ];

    $defaultWebSiteSchema = [
        '@type' => 'WebSite',
        '@id' => $baseUrl . '/#website',
        'url' => $baseUrl,
        'name' => $siteName,
        'publisher' => ['@id' => $baseUrl . '/#organization'],
    ];

    $graph = array_merge([$defaultOrgSchema, $defaultWebSiteSchema], is_array($schemas) ? $schemas : []);
@endphp

<title>{{ $resolvedTitle }}</title>
<meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($resolvedDesc), 160) }}"/>
@if($keywords)
<meta name="keywords" content="{{ $keywords }}"/>
@endif
<link rel="canonical" href="{{ $resolvedCanonical }}"/>
<meta name="robots" content="{{ $noindex ? 'noindex, nofollow' : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1' }}"/>

{{-- Favicons --}}
<link rel="icon" type="image/svg+xml" href="{{ setting('favicon_url') ?: asset('favicon.svg') }}"/>
<link rel="alternate icon" href="{{ asset('favicon.ico') }}"/>
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}"/>

{{-- OpenGraph --}}
<meta property="og:site_name" content="{{ $siteName }}"/>
<meta property="og:type" content="{{ $type }}"/>
<meta property="og:title" content="{{ $resolvedTitle }}"/>
<meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($resolvedDesc), 160) }}"/>
<meta property="og:url" content="{{ $resolvedCanonical }}"/>
<meta property="og:image" content="{{ $resolvedImage }}"/>
@if($publishedTime)
<meta property="article:published_time" content="{{ $publishedTime }}"/>
@endif
@if($modifiedTime)
<meta property="article:modified_time" content="{{ $modifiedTime }}"/>
@endif
@if($author)
<meta property="article:author" content="{{ $author }}"/>
@endif

{{-- Twitter Card --}}
<meta name="twitter:card" content="summary_large_image"/>
<meta name="twitter:title" content="{{ $resolvedTitle }}"/>
<meta name="twitter:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($resolvedDesc), 160) }}"/>
<meta name="twitter:image" content="{{ $resolvedImage }}"/>

{{-- Structured Data (JSON-LD @graph) --}}
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
