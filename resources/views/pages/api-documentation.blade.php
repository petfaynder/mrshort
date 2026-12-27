@php
    $siteName = setting('site_name') ?: (config('app.name') && config('app.name') !== 'Laravel' ? config('app.name') : 'MRShort');
    $apiBaseUrl = url('/api');
    $localeService = app(\App\Services\Seo\SeoLocaleService::class);
    $schemaBuilder = app(\App\Services\Seo\SeoSchemaBuilder::class);
    $currentLocale = $localeService->currentLocale();
    $isRtl = $localeService->isRtl($currentLocale);
    $canonicalUrl = $localeService->localizedUrl('api.documentation');
    $apiSchemas = [
        $schemaBuilder->breadcrumb([
            ['name' => __('seo.nav.home'), 'url' => $localeService->localizedUrl('home')],
            ['name' => __('seo.nav.api_documentation'), 'url' => $canonicalUrl],
        ]),
    ];
@endphp
<!DOCTYPE html>
<html class="dark" lang="{{ $currentLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <x-seo-head
        :title="__('pages.api_docs.meta_title', ['site' => $siteName])"
        :description="__('pages.api_docs.meta_desc', ['site' => $siteName])"
        :canonical="$canonicalUrl"
        :schemas="$apiSchemas"
    />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300..700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/atom-one-dark.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js"></script>
    {!! setting('front_head_code', '') !!}
</head>
<body class="bg-[#050505] text-white font-display overflow-x-hidden">
    @include('partials.header')

    <main class="pt-32 pb-24 px-4 sm:px-8">
        <div class="max-w-6xl mx-auto">
            <div class="mb-12">
                <h1 class="text-5xl md:text-7xl font-bold tracking-tighter text-white mb-6 leading-none">
                    {{ __('pages.api_docs.h1_1') }}<br/>
                    <span class="text-cyan-400">{{ __('pages.api_docs.h1_2') }}</span>
                </h1>
                <p class="text-gray-300 text-lg max-w-2xl">{{ __('pages.api_docs.subtitle', ['site' => $siteName]) }}</p>
            </div>

            <!-- Quick Start -->
            <div class="mb-16">
                <div class="bg-gradient-to-r from-electric-blue/20 to-bright-magenta/20 border border-electric-blue/30 rounded-3xl p-8 md:p-12">
                    <div class="flex items-center gap-4 mb-6">
                        <span class="material-symbols-outlined text-4xl text-electric-blue">rocket_launch</span>
                        <h2 class="text-3xl font-bold text-white">{{ __('pages.api_docs.quickstart_title') }}</h2>
                    </div>
                    <p class="text-gray-300 text-lg mb-6">{{ __('pages.api_docs.quickstart_sub', ['site' => $siteName]) }}</p>
                    <div class="grid md:grid-cols-3 gap-6">
                        <div class="bg-black/30 rounded-2xl p-6 text-center">
                            <div class="text-4xl font-bold text-electric-blue mb-2">1</div>
                            <p class="text-gray-300">{{ __('pages.api_docs.qs_1', ['site' => $siteName]) }}</p>
                        </div>
                        <div class="bg-black/30 rounded-2xl p-6 text-center">
                            <div class="text-4xl font-bold text-bright-magenta mb-2">2</div>
                            <p class="text-gray-300">{{ __('pages.api_docs.qs_2') }}</p>
                        </div>
                        <div class="bg-black/30 rounded-2xl p-6 text-center">
                            <div class="text-4xl font-bold text-electric-blue mb-2">3</div>
                            <p class="text-gray-300">{{ __('pages.api_docs.qs_3') }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Base URL -->
            <div class="mb-12">
                <h2 class="text-2xl font-bold text-white mb-4 flex items-center gap-3">
                    <span class="material-symbols-outlined text-electric-blue">link</span>
                    {{ __('pages.api_docs.base_url') }}
                </h2>
                <div class="bg-gray-900 rounded-xl p-6 border border-gray-800 font-mono">
                    <span class="text-gray-400 select-none">{{ __('pages.api_docs.base_url') }}: </span>
                    <span class="text-cyan-400">{{ $apiBaseUrl }}</span>
                </div>
            </div>

            <!-- Authentication -->
            <div class="mb-12 bg-white/5 border border-white/10 rounded-3xl p-8 md:p-12">
                <h2 class="text-2xl font-bold text-white mb-4 flex items-center gap-3">
                    <span class="material-symbols-outlined text-electric-blue">key</span>
                    {{ __('pages.api_docs.auth_title') }}
                </h2>
                <p class="text-gray-300 leading-relaxed mb-6">
                    {{ __('pages.api_docs.auth_desc') }}
                </p>
                <div class="bg-gray-900 rounded-xl p-6 border border-gray-800 overflow-x-auto" dir="ltr">
                    <pre class="text-sm"><code class="language-http">Authorization: Bearer YOUR_API_TOKEN
Content-Type: application/json
Accept: application/json</code></pre>
                </div>
                <div class="mt-6 p-4 bg-yellow-500/10 border border-yellow-500/30 rounded-xl flex items-start gap-3">
                    <span class="material-symbols-outlined text-yellow-500">warning</span>
                    <p class="text-yellow-200 text-sm">{{ __('pages.api_docs.auth_warn') }}</p>
                </div>
            </div>

            <!-- Endpoints -->
            <div class="space-y-12">

                <!-- Quick API (AdLinkFly / Telegram Bot Compatible) -->
                <div class="bg-white/5 border border-cyan-500/30 rounded-3xl p-8 md:p-12">
                    <div class="flex flex-wrap items-center gap-3 mb-6">
                        <span class="px-3 py-1 bg-cyan-500 text-black text-sm font-bold rounded-lg">GET</span>
                        <h3 class="text-2xl font-bold text-white">/api <span class="text-sm font-normal text-cyan-300 ms-2">{{ __('pages.api_docs.quick_api_sub') }}</span></h3>
                    </div>
                    <p class="text-gray-300 leading-relaxed mb-6">
                        {{ __('pages.api_docs.quick_api_desc') }}
                    </p>

                    <h4 class="text-lg font-bold text-white mb-4">Query Parameters</h4>
                    <div class="overflow-x-auto mb-6">
                        <table class="w-full text-left">
                            <thead>
                                <tr class="border-b border-gray-800">
                                    <th class="py-3 px-4 text-gray-400 font-medium">Parameter</th>
                                    <th class="py-3 px-4 text-gray-400 font-medium">Required</th>
                                    <th class="py-3 px-4 text-gray-400 font-medium">Description</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="border-b border-gray-800/50">
                                    <td class="py-3 px-4 text-cyan-400 font-mono">api</td>
                                    <td class="py-3 px-4"><span class="text-green-400">Yes</span></td>
                                    <td class="py-3 px-4 text-gray-300">Your publisher API token</td>
                                </tr>
                                <tr class="border-b border-gray-800/50">
                                    <td class="py-3 px-4 text-cyan-400 font-mono">url</td>
                                    <td class="py-3 px-4"><span class="text-green-400">Yes</span></td>
                                    <td class="py-3 px-4 text-gray-300">Destination URL to shorten (URL-encoded)</td>
                                </tr>
                                <tr class="border-b border-gray-800/50">
                                    <td class="py-3 px-4 text-cyan-400 font-mono">alias</td>
                                    <td class="py-3 px-4"><span class="text-gray-400">No</span></td>
                                    <td class="py-3 px-4 text-gray-300">Optional custom alias (4–16 chars: letters, numbers, <code class="text-gray-200">-</code>, <code class="text-gray-200">_</code>)</td>
                                </tr>
                                <tr class="border-b border-gray-800/50">
                                    <td class="py-3 px-4 text-cyan-400 font-mono">format</td>
                                    <td class="py-3 px-4"><span class="text-gray-400">No</span></td>
                                    <td class="py-3 px-4 text-gray-300">Pass <code class="text-cyan-300">text</code> to receive only the raw shortened URL string instead of JSON</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <h4 class="text-lg font-bold text-white mb-4">Quick API URL Examples</h4>
                    <div class="bg-gray-900 rounded-xl p-6 border border-gray-800 overflow-x-auto mb-6">
                        <pre class="text-sm"><code class="language-bash"># Plain-text output (ideal for scripts &amp; simple bots)
GET {{ url('/api') }}?api=YOUR_API_TOKEN&amp;url=https://example.com&amp;alias=optional&amp;format=text

# JSON output (AdLinkFly standard format)
GET {{ url('/api') }}?api=YOUR_API_TOKEN&amp;url=https://example.com</code></pre>
                    </div>

                    <h4 class="text-lg font-bold text-white mb-4">JSON Response</h4>
                    <div class="bg-gray-900 rounded-xl p-6 border border-gray-800 overflow-x-auto">
                        <pre class="text-sm"><code class="language-json">{
  "status": "success",
  "message": "",
  "shortenedUrl": "{{ url('/abc123') }}"
}</code></pre>
                    </div>
                </div>

                <!-- Shorten Link Endpoint -->
                <div class="bg-white/5 border border-white/10 rounded-3xl p-8 md:p-12">
                    <div class="flex items-center gap-4 mb-6">
                        <span class="px-3 py-1 bg-green-500 text-white text-sm font-bold rounded-lg">POST</span>
                        <h3 class="text-2xl font-bold text-white">/shorten</h3>
                    </div>
                    <p class="text-gray-300 leading-relaxed mb-6">
                        {{ __('pages.api_docs.shorten_desc') }}
                    </p>

                    <h4 class="text-lg font-bold text-white mb-4">Request Body</h4>
                    <div class="overflow-x-auto mb-6">
                        <table class="w-full text-left">
                            <thead>
                                <tr class="border-b border-gray-800">
                                    <th class="py-3 px-4 text-gray-400 font-medium">Parameter</th>
                                    <th class="py-3 px-4 text-gray-400 font-medium">Type</th>
                                    <th class="py-3 px-4 text-gray-400 font-medium">Required</th>
                                    <th class="py-3 px-4 text-gray-400 font-medium">Description</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="border-b border-gray-800/50">
                                    <td class="py-3 px-4 text-cyan-400 font-mono">url</td>
                                    <td class="py-3 px-4 text-gray-300">string</td>
                                    <td class="py-3 px-4"><span class="text-green-400">Yes</span></td>
                                    <td class="py-3 px-4 text-gray-300">The original HTTP/HTTPS URL to shorten (max 2048 chars)</td>
                                </tr>
                                <tr class="border-b border-gray-800/50">
                                    <td class="py-3 px-4 text-cyan-400 font-mono">alias</td>
                                    <td class="py-3 px-4 text-gray-300">string</td>
                                    <td class="py-3 px-4"><span class="text-gray-400">No</span></td>
                                    <td class="py-3 px-4 text-gray-300">Custom alias for the short link (4–16 chars: alphanumeric, dash, underscore)</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <h4 class="text-lg font-bold text-white mb-4">Example Request</h4>
                    <div class="bg-gray-900 rounded-xl p-6 border border-gray-800 overflow-x-auto mb-6">
                        <pre class="text-sm"><code class="language-bash">curl -X POST {{ $apiBaseUrl }}/shorten \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "url": "https://example.com/very-long-url-that-needs-shortening",
    "alias": "my-guide"
  }'</code></pre>
                    </div>

                    <h4 class="text-lg font-bold text-white mb-4">Success Response</h4>
                    <div class="bg-gray-900 rounded-xl p-6 border border-gray-800 overflow-x-auto">
                        <pre class="text-sm"><code class="language-json">{
  "success": true,
  "short_link": "{{ url('/my-guide') }}",
  "code": "my-guide",
  "original_url": "https://example.com/very-long-url-that-needs-shortening"
}</code></pre>
                    </div>
                </div>

                <!-- Get Link Stats Endpoint -->
                <div class="bg-white/5 border border-white/10 rounded-3xl p-8 md:p-12">
                    <div class="flex items-center gap-4 mb-6">
                        <span class="px-3 py-1 bg-blue-500 text-white text-sm font-bold rounded-lg">GET</span>
                        <h3 class="text-2xl font-bold text-white">/stats/{code}</h3>
                    </div>
                    <p class="text-gray-300 leading-relaxed mb-6">
                        {{ __('pages.api_docs.stats_desc') }}
                    </p>

                    <h4 class="text-lg font-bold text-white mb-4">Path Parameters</h4>
                    <div class="overflow-x-auto mb-6">
                        <table class="w-full text-left">
                            <thead>
                                <tr class="border-b border-gray-800">
                                    <th class="py-3 px-4 text-gray-400 font-medium">Parameter</th>
                                    <th class="py-3 px-4 text-gray-400 font-medium">Type</th>
                                    <th class="py-3 px-4 text-gray-400 font-medium">Description</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="border-b border-gray-800/50">
                                    <td class="py-3 px-4 text-cyan-400 font-mono">code</td>
                                    <td class="py-3 px-4 text-gray-300">string</td>
                                    <td class="py-3 px-4 text-gray-300">The short code / alias of the link</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <h4 class="text-lg font-bold text-white mb-4">Example Request</h4>
                    <div class="bg-gray-900 rounded-xl p-6 border border-gray-800 overflow-x-auto mb-6">
                        <pre class="text-sm"><code class="language-bash">curl -X GET {{ $apiBaseUrl }}/stats/abc123 \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/json"</code></pre>
                    </div>

                    <h4 class="text-lg font-bold text-white mb-4">Success Response</h4>
                    <div class="bg-gray-900 rounded-xl p-6 border border-gray-800 overflow-x-auto">
                        <pre class="text-sm"><code class="language-json">{
  "success": true,
  "code": "abc123",
  "original_url": "https://example.com/very-long-url",
  "total_clicks": 1542,
  "unique_clicks": 1203,
  "earnings": 12.45,
  "created_at": "2026-01-15T10:30:00.000000Z",
  "countries": {
    "US": 523,
    "GB": 234,
    "DE": 156
  },
  "devices": {
    "Mobile": 892,
    "Desktop": 587,
    "Tablet": 63
  },
  "data": {
    "code": "abc123",
    "original_url": "https://example.com/very-long-url",
    "total_clicks": 1542,
    "unique_clicks": 1203,
    "earnings": 12.45,
    "created_at": "2026-01-15T10:30:00.000000Z",
    "countries": {
      "US": 523,
      "GB": 234,
      "DE": 156
    },
    "devices": {
      "Mobile": 892,
      "Desktop": 587,
      "Tablet": 63
    }
  }
}</code></pre>
                    </div>
                </div>

                <!-- Get All Links Endpoint -->
                <div class="bg-white/5 border border-white/10 rounded-3xl p-8 md:p-12">
                    <div class="flex items-center gap-4 mb-6">
                        <span class="px-3 py-1 bg-blue-500 text-white text-sm font-bold rounded-lg">GET</span>
                        <h3 class="text-2xl font-bold text-white">/links</h3>
                    </div>
                    <p class="text-gray-300 leading-relaxed mb-6">
                        {{ __('pages.api_docs.links_desc') }}
                    </p>

                    <h4 class="text-lg font-bold text-white mb-4">Query Parameters</h4>
                    <div class="overflow-x-auto mb-6">
                        <table class="w-full text-left">
                            <thead>
                                <tr class="border-b border-gray-800">
                                    <th class="py-3 px-4 text-gray-400 font-medium">Parameter</th>
                                    <th class="py-3 px-4 text-gray-400 font-medium">Type</th>
                                    <th class="py-3 px-4 text-gray-400 font-medium">Default</th>
                                    <th class="py-3 px-4 text-gray-400 font-medium">Description</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="border-b border-gray-800/50">
                                    <td class="py-3 px-4 text-cyan-400 font-mono">page</td>
                                    <td class="py-3 px-4 text-gray-300">integer</td>
                                    <td class="py-3 px-4 text-gray-400">1</td>
                                    <td class="py-3 px-4 text-gray-300">Page number for pagination</td>
                                </tr>
                                <tr class="border-b border-gray-800/50">
                                    <td class="py-3 px-4 text-cyan-400 font-mono">per_page</td>
                                    <td class="py-3 px-4 text-gray-300">integer</td>
                                    <td class="py-3 px-4 text-gray-400">15</td>
                                    <td class="py-3 px-4 text-gray-300">Number of results per page (default: 15, max: 100)</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <h4 class="text-lg font-bold text-white mb-4">Example Request</h4>
                    <div class="bg-gray-900 rounded-xl p-6 border border-gray-800 overflow-x-auto">
                        <pre class="text-sm"><code class="language-bash">curl -X GET "{{ $apiBaseUrl }}/links?page=1&amp;per_page=15" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/json"</code></pre>
                    </div>
                </div>

            </div>

            <!-- Error Codes -->
            <div class="mt-16 bg-white/5 border border-white/10 rounded-3xl p-8 md:p-12">
                <h2 class="text-2xl font-bold text-white mb-6 flex items-center gap-3">
                    <span class="material-symbols-outlined text-bright-magenta">error</span>
                    {{ __('pages.api_docs.errors_title') }}
                </h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="border-b border-gray-800">
                                <th class="py-3 px-4 text-gray-400 font-medium">Code</th>
                                <th class="py-3 px-4 text-gray-400 font-medium">Status</th>
                                <th class="py-3 px-4 text-gray-400 font-medium">Description</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="border-b border-gray-800/50">
                                <td class="py-3 px-4 text-yellow-500 font-mono">400</td>
                                <td class="py-3 px-4 text-white">Bad Request</td>
                                <td class="py-3 px-4 text-gray-300">Invalid request parameters or malformed JSON</td>
                            </tr>
                            <tr class="border-b border-gray-800/50">
                                <td class="py-3 px-4 text-red-500 font-mono">401</td>
                                <td class="py-3 px-4 text-white">Unauthorized</td>
                                <td class="py-3 px-4 text-gray-300">Missing or invalid API token</td>
                            </tr>
                            <tr class="border-b border-gray-800/50">
                                <td class="py-3 px-4 text-red-500 font-mono">403</td>
                                <td class="py-3 px-4 text-white">Forbidden</td>
                                <td class="py-3 px-4 text-gray-300">Account suspended or access denied to the requested link</td>
                            </tr>
                            <tr class="border-b border-gray-800/50">
                                <td class="py-3 px-4 text-yellow-500 font-mono">404</td>
                                <td class="py-3 px-4 text-white">Not Found</td>
                                <td class="py-3 px-4 text-gray-300">The requested short link was not found</td>
                            </tr>
                            <tr class="border-b border-gray-800/50">
                                <td class="py-3 px-4 text-orange-500 font-mono">422</td>
                                <td class="py-3 px-4 text-white">Validation Error</td>
                                <td class="py-3 px-4 text-gray-300">Invalid URL, blocked domain, or taken custom alias</td>
                            </tr>
                            <tr class="border-b border-gray-800/50">
                                <td class="py-3 px-4 text-red-500 font-mono">429</td>
                                <td class="py-3 px-4 text-white">Too Many Requests</td>
                                <td class="py-3 px-4 text-gray-300">Per-minute API rate limit exceeded</td>
                            </tr>
                            <tr class="border-b border-gray-800/50">
                                <td class="py-3 px-4 text-red-500 font-mono">500</td>
                                <td class="py-3 px-4 text-white">Server Error</td>
                                <td class="py-3 px-4 text-gray-300">Internal server error</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Rate Limits -->
            <div class="mt-12 bg-white/5 border border-white/10 rounded-3xl p-8 md:p-12">
                <h2 class="text-2xl font-bold text-white mb-6 flex items-center gap-3">
                    <span class="material-symbols-outlined text-electric-blue">speed</span>
                    {{ __('pages.api_docs.ratelimit_title') }}
                </h2>
                <div class="bg-gray-900/60 rounded-2xl p-6 border border-gray-800">
                    <h3 class="text-xl font-bold text-cyan-400 mb-2">{{ __('pages.api_docs.ratelimit_tier') }}</h3>
                    <p class="text-gray-300">{{ __('pages.api_docs.ratelimit_desc') }}</p>
                </div>
                <p class="text-gray-400 text-sm mt-6"><code class="text-gray-300">X-RateLimit-Limit</code> • <code class="text-gray-300">X-RateLimit-Remaining</code></p>
            </div>

            <!-- Support -->
            <div class="mt-12 text-center">
                <p class="text-gray-400 mb-4">{{ __('pages.api_docs.support_prompt', ['site' => $siteName]) }}</p>
                <a href="{{ $localeService->localizedUrl('contact') }}" class="inline-flex items-center gap-2 text-cyan-400 hover:text-white transition-colors font-semibold">
                    <span class="material-symbols-outlined">mail</span>
                    {{ __('pages.api_docs.support_cta') }}
                </a>
            </div>

        </div>
    </main>

    @include('partials.footer')

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (window.hljs) {
                hljs.highlightAll();
            }
        });
    </script>
    {!! setting('footer_code', '') !!}
</body>
</html>
