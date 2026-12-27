@props([
    'title' => null,
    'description' => null,
    'canonical' => null,
    'image' => null,
    'type' => 'website',
    'noindex' => false,
    'robotsContent' => null,
    'keywords' => null,
    'publishedTime' => null,
    'modifiedTime' => null,
    'author' => null,
    'schemas' => [],
    'alternates' => null,
])

@php
    $localeService = app(\App\Services\Seo\SeoLocaleService::class);
    $schemaBuilder = app(\App\Services\Seo\SeoSchemaBuilder::class);
    $currentLocale = $localeService->currentLocale();

    $siteName = $schemaBuilder->siteName();
    $resolvedTitle = $title ?: setting('seo_meta_title', $siteName . ' - Monetize Your Links | Highest CPM Rates');
    $resolvedDesc = $description ?: setting('seo_description', 'Turn your links into revenue. Get the highest CPM rates in the industry, instant payouts, and powerful analytics.');
    $resolvedCanonical = $canonical ?: $localeService->localizedCurrentUrl($currentLocale);

    $resolvedImage = $schemaBuilder->defaultOgImage();
    if ($image) {
        $candidate = (str_starts_with($image, 'http://') || str_starts_with($image, 'https://')) ? $image : url($image);
        if (!str_ends_with(strtolower($candidate), '.svg')) {
            $resolvedImage = $candidate;
        }
    }

    $resolvedAlternates = $alternates === null
        ? $localeService->alternatesForCurrentRoute()
        : (is_array($alternates) ? $alternates : []);

    $ogLocale = $localeService->ogLocale($currentLocale);
    $altOgLocales = [];
    if ($alternates === null) {
        $altOgLocales = $localeService->alternateOgLocales($currentLocale);
    } else {
        foreach (array_keys($resolvedAlternates) as $locKey) {
            if ($locKey !== 'x-default' && $locKey !== $currentLocale && in_array($locKey, $localeService->activeLocales(), true)) {
                $altOgLocales[] = $localeService->ogLocale($locKey);
            }
        }
    }

    $resolvedRobots = $robotsContent
        ?: ($noindex
            ? 'noindex, nofollow'
            : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1');

    $graph = array_merge(
        [
            $schemaBuilder->organization($resolvedImage),
            $schemaBuilder->website($currentLocale),
        ],
        is_array($schemas) ? $schemas : []
    );

    $jsonLd = $schemaBuilder->buildGraph($graph);
@endphp

<title>{{ $resolvedTitle }}</title>
<meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($resolvedDesc), 160) }}"/>
@if($keywords)
<meta name="keywords" content="{{ $keywords }}"/>
@endif
<link rel="canonical" href="{{ $resolvedCanonical }}"/>
@foreach($resolvedAlternates as $hreflang => $href)
<link rel="alternate" hreflang="{{ $hreflang }}" href="{{ $href }}"/>
@endforeach
<meta name="robots" content="{{ $resolvedRobots }}"/>

{{-- Favicons --}}
<link rel="icon" type="image/svg+xml" href="{{ setting('favicon_url') ?: asset('favicon.svg') }}"/>
<link rel="alternate icon" href="{{ asset('favicon.ico') }}"/>
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}"/>

{{-- OpenGraph --}}
<meta property="og:site_name" content="{{ $siteName }}"/>
<meta property="og:type" content="{{ $type }}"/>
<meta property="og:locale" content="{{ $ogLocale }}"/>
@foreach($altOgLocales as $altOg)
<meta property="og:locale:alternate" content="{{ $altOg }}"/>
@endforeach
<meta property="og:title" content="{{ $resolvedTitle }}"/>
<meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($resolvedDesc), 160) }}"/>
<meta property="og:url" content="{{ $resolvedCanonical }}"/>
<meta property="og:image" content="{{ $resolvedImage }}"/>
<meta property="og:image:width" content="1200"/>
<meta property="og:image:height" content="630"/>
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

{{-- Structured Data (JSON-LD) --}}
<script type="application/ld+json">{!! $jsonLd !!}</script>
