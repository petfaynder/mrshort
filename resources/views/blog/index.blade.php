@php
    $siteName = setting('site_name') ?: (config('app.name') && config('app.name') !== 'Laravel' ? config('app.name') : 'MRShort');
    $localeService = app(\App\Services\Seo\SeoLocaleService::class);
    $currentLocale = $localeService->currentLocale();
@endphp
@extends('layouts.blog')

@section('seo_head')
    <x-seo-head
        :title="__('seo.blog.title') . ' - ' . $siteName"
        :description="__('seo.blog.subtitle')"
        :canonical="$canonicalUrl ?? $localeService->localizedUrl('blog.index')"
        :image="asset('images/og/mrshort-og-blog.png')"
        :robotsContent="$robotsContent ?? null"
        :alternates="$alternates ?? null"
        :schemas="$schemas ?? []"
    />
@endsection

@section('content')
<div class="min-h-screen bg-[#050505] relative overflow-hidden">
    <!-- Background Grid -->
    <div class="absolute inset-0 bg-[linear-gradient(to_right,#80808012_1px,transparent_1px),linear-gradient(to_bottom,#80808012_1px,transparent_1px)] bg-[size:24px_24px]"></div>

    <!-- Spotlight Effect -->
    <div class="absolute top-0 left-1/4 w-[600px] h-[600px] bg-electric-blue/5 rounded-full blur-[150px]"></div>
    <div class="absolute bottom-0 right-1/4 w-[600px] h-[600px] bg-bright-magenta/5 rounded-full blur-[150px]"></div>

    <div class="relative z-10 py-16 sm:py-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Header -->
            <div class="text-center mb-16">
                <div class="inline-flex items-center px-5 py-2 rounded-full border border-cyan-500/40 bg-cyan-500/10 backdrop-blur-sm mb-6">
                    <span class="text-sm font-mono text-cyan-300 font-semibold tracking-wider uppercase">{{ __('seo.nav.blog') }}</span>
                </div>
                <h1 class="text-5xl md:text-7xl font-bold tracking-tighter text-white mb-6 leading-none">
                    {{ __('seo.blog.title') }}<span class="text-transparent bg-clip-text bg-gradient-to-r from-electric-blue to-bright-magenta">.</span>
                </h1>
                <p class="text-xl text-gray-300 max-w-2xl mx-auto">
                    {{ __('seo.blog.subtitle') }}
                </p>
            </div>

            @if(!empty($isFallback))
                <div class="mb-10 p-5 rounded-2xl bg-cyan-500/10 border border-cyan-500/30 text-cyan-200 flex items-center gap-3">
                    <span class="material-symbols-outlined text-cyan-400">translate</span>
                    <p class="text-sm sm:text-base">{{ __('seo.blog.fallback_notice') }}</p>
                </div>
            @endif

            <!-- Featured Posts -->
            @if($featuredPosts->count() > 0 && !request('search') && !request('category'))
            <div class="mb-16">
                <h2 class="text-2xl font-bold text-white mb-8 flex items-center gap-3">
                    <span class="material-symbols-outlined text-electric-blue">star</span>
                    {{ __('seo.blog.featured_posts') }}
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    @foreach($featuredPosts as $featured)
                    @php
                        $featLocale = $featured->locale ?? 'en';
                        $featUrl = $localeService->localizedUrl('blog.show', ['slug' => $featured->slug], $featLocale);
                    @endphp
                    <a href="{{ $featUrl }}" class="group relative bg-white/5 border border-white/10 rounded-2xl overflow-hidden hover:border-electric-blue/50 transition-all duration-300 hover:scale-[1.02]">
                        @if($featured->featured_image_url)
                        <img src="{{ $featured->featured_image_url }}" alt="{{ $featured->title }}" class="w-full h-48 object-cover group-hover:scale-105 transition-transform duration-500">
                        @else
                        <div class="w-full h-48 bg-gradient-to-br from-electric-blue/20 to-bright-magenta/20 flex items-center justify-center">
                            <span class="material-symbols-outlined text-5xl text-white/30">article</span>
                        </div>
                        @endif
                        <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-transparent to-transparent"></div>
                        <div class="absolute bottom-0 left-0 right-0 p-6">
                            @if($featured->category)
                            <span class="inline-block px-3 py-1 text-xs font-semibold text-electric-blue bg-electric-blue/10 rounded-full mb-3">{{ $featured->category->name }}</span>
                            @endif
                            <h3 class="text-lg font-bold text-white group-hover:text-electric-blue transition-colors line-clamp-2">{{ $featured->title }}</h3>
                        </div>
                    </a>
                    @endforeach
                </div>
            </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
                <!-- Sidebar -->
                <div class="lg:col-span-1 order-2 lg:order-1">
                    <!-- Search -->
                    <div class="bg-white/5 border border-white/10 rounded-2xl p-6 mb-6 backdrop-blur-sm">
                        <h3 class="text-lg font-semibold text-white mb-4 flex items-center gap-2">
                            <span class="material-symbols-outlined text-electric-blue">search</span>
                            {{ __('seo.blog.search_title') }}
                        </h3>
                        <form action="{{ $localeService->localizedUrl('blog.index') }}" method="GET">
                            @if(request('category'))
                                <input type="hidden" name="category" value="{{ request('category') }}">
                            @endif
                            <div class="relative">
                                <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('seo.blog.search_placeholder') }}"
                                    class="w-full bg-white/5 border border-white/10 rounded-xl py-3 ps-4 pe-10 text-white placeholder-gray-400 focus:ring-2 focus:ring-electric-blue/50 focus:border-electric-blue/50 transition-all">
                                <button type="submit" aria-label="{{ __('seo.blog.search_title') }}" class="absolute end-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-electric-blue transition-colors">
                                    <span class="material-symbols-outlined rtl:rotate-180">arrow_forward</span>
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Categories -->
                    <div class="bg-white/5 border border-white/10 rounded-2xl p-6 backdrop-blur-sm">
                        <h3 class="text-lg font-semibold text-white mb-4 flex items-center gap-2">
                            <span class="material-symbols-outlined text-bright-magenta">category</span>
                            {{ __('seo.blog.categories_title') }}
                        </h3>
                        <ul class="space-y-2">
                            <li>
                                <a href="{{ $localeService->localizedUrl('blog.index') }}" class="flex justify-between items-center py-2.5 px-4 rounded-xl {{ !request('search') && !request('category') ? 'bg-gradient-to-r from-electric-blue to-bright-magenta text-white' : 'text-gray-300 hover:bg-white/5' }} transition-all">
                                    <span>{{ __('seo.blog.all_categories') }}</span>
                                    <span class="text-sm opacity-80">{{ $totalPublishedCount ?? $posts->total() }}</span>
                                </a>
                            </li>
                            @foreach($categories as $category)
                            <li>
                                <a href="{{ $localeService->localizedUrl('blog.category', ['slug' => $category->slug], !empty($isFallback) ? 'en' : $currentLocale) }}" class="flex justify-between items-center py-2.5 px-4 rounded-xl {{ request('category') == $category->slug ? 'bg-gradient-to-r from-electric-blue to-bright-magenta text-white' : 'text-gray-300 hover:bg-white/5' }} transition-all">
                                    <span>{{ $category->name }}</span>
                                    <span class="text-sm opacity-80">{{ $category->posts_count }}</span>
                                </a>
                            </li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                <!-- Posts Grid -->
                <div class="lg:col-span-3 order-1 lg:order-2">
                    @if($posts->count() > 0)
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        @foreach($posts as $post)
                        @php
                            $postLoc = $post->locale ?? 'en';
                            $postUrl = $localeService->localizedUrl('blog.show', ['slug' => $post->slug], $postLoc);
                        @endphp
                        <article class="group bg-white/5 border border-white/10 rounded-2xl overflow-hidden hover:border-white/20 transition-all duration-300 hover:scale-[1.01]">
                            <a href="{{ $postUrl }}">
                                @if($post->featured_image_url)
                                <img src="{{ $post->featured_image_url }}" alt="{{ $post->title }}" class="w-full h-48 object-cover group-hover:scale-105 transition-transform duration-500">
                                @else
                                <div class="w-full h-48 bg-gradient-to-br from-gray-800 to-gray-900 flex items-center justify-center">
                                    <span class="material-symbols-outlined text-5xl text-gray-600">article</span>
                                </div>
                                @endif
                            </a>
                            <div class="p-6">
                                <div class="flex items-center gap-4 mb-3">
                                    @if($post->category)
                                    <span class="text-xs font-semibold text-electric-blue uppercase tracking-wider">{{ $post->category->name }}</span>
                                    @endif
                                    <span class="text-xs text-gray-400">{{ $post->published_at->format('M d, Y') }}</span>
                                </div>
                                <a href="{{ $postUrl }}">
                                    <h2 class="text-xl font-bold text-white mb-3 group-hover:text-electric-blue transition-colors line-clamp-2">{{ $post->title }}</h2>
                                </a>
                                <p class="text-gray-300 text-sm line-clamp-3 mb-4">{{ $post->excerpt ?: Str::limit(strip_tags($post->content), 150) }}</p>
                                <div class="flex items-center justify-between pt-4 border-t border-white/10">
                                    <div class="flex items-center gap-2">
                                        @if($post->author)
                                        <div class="w-7 h-7 rounded-full bg-cyan-500/20 border border-cyan-500/40 flex items-center justify-center text-xs font-bold text-cyan-300">
                                            {{ strtoupper(substr($post->author->name, 0, 1)) }}
                                        </div>
                                        <span class="text-sm text-gray-300">{{ $post->author->name }}</span>
                                        @endif
                                    </div>
                                    <span class="text-xs text-gray-400 flex items-center gap-1">
                                        <span class="material-symbols-outlined text-sm">schedule</span>
                                        {{ __('seo.blog.min_read', ['min' => $post->reading_time]) }}
                                    </span>
                                </div>
                            </div>
                        </article>
                        @endforeach
                    </div>

                    <!-- Pagination -->
                    <div class="mt-10">
                        {{ $posts->links() }}
                    </div>
                    @else
                    <div class="text-center py-16 bg-white/5 border border-white/10 rounded-2xl">
                        <span class="material-symbols-outlined text-6xl text-gray-600 mb-4">article</span>
                        <h3 class="text-2xl font-bold text-white mb-2">{{ __('seo.blog.no_posts_title') }}</h3>
                        <p class="text-gray-400 mb-6">{{ __('seo.blog.no_posts_desc') }}</p>
                        <a href="{{ $localeService->localizedUrl('blog.index') }}" class="inline-flex items-center gap-2 px-6 py-3 bg-gradient-to-r from-electric-blue to-bright-magenta text-white font-bold rounded-full hover:scale-105 transition-transform">
                            <span>{{ __('seo.blog.all_categories') }}</span>
                            <span class="material-symbols-outlined">arrow_forward</span>
                        </a>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
