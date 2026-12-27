@php
    $siteName = setting('site_name') ?: (config('app.name') && config('app.name') !== 'Laravel' ? config('app.name') : 'MRShort');
    $localeService = app(\App\Services\Seo\SeoLocaleService::class);
    $feedbackIndexUrl = $localeService->localizedUrl('feedback.index');
    $roadmapColumns = [
        [
            'title' => __('seo.feedback_ui.status_planned'),
            'dot' => 'bg-blue-500',
            'badge' => 'bg-blue-500/15 text-blue-500 dark:text-blue-400',
            'emptyIcon' => 'event_note',
            'emptyText' => __('seo.feedback_ui.planned_empty'),
            'items' => $plannedPosts ?? collect(),
        ],
        [
            'title' => __('seo.feedback_ui.status_in_progress'),
            'dot' => 'bg-amber-500',
            'badge' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400',
            'emptyIcon' => 'construction',
            'emptyText' => __('seo.feedback_ui.in_progress_empty'),
            'items' => $inProgressPosts ?? collect(),
        ],
        [
            'title' => __('seo.feedback_ui.status_shipped'),
            'dot' => 'bg-emerald-500',
            'badge' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
            'emptyIcon' => 'verified',
            'emptyText' => __('seo.feedback_ui.completed_empty'),
            'items' => $completedPosts ?? collect(),
        ],
    ];
@endphp
<div class="py-10">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="text-center mb-12">
            <h1 class="text-3xl sm:text-4xl font-bold text-heading-light dark:text-heading-dark mb-3">
                🗺️ {{ __('seo.feedback_ui.roadmap_title') }}
            </h1>
            <p class="text-lg text-text-light dark:text-text-dark max-w-2xl mx-auto">
                {{ __('seo.feedback_ui.roadmap_subtitle', ['site' => $siteName]) }}
            </p>
            <a href="{{ $feedbackIndexUrl }}" class="inline-flex items-center gap-2 mt-4 text-primary hover:underline text-sm font-medium">
                <span class="material-symbols-outlined text-lg rtl:rotate-180">arrow_back</span>
                {{ __('seo.feedback_ui.back_to_feedback') }}
            </a>
        </div>

        {{-- Live Roadmap 3-Column Board (Always Rendered) --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-12">
            @foreach($roadmapColumns as $col)
                <div class="bg-card-light dark:bg-card-dark rounded-2xl border border-border-light dark:border-border-dark p-5 flex flex-col">
                    <h2 class="font-bold text-heading-light dark:text-heading-dark mb-4 pb-3 border-b border-border-light dark:border-border-dark flex items-center justify-between">
                        <span class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full {{ $col['dot'] }}"></span>
                            <span>{{ $col['title'] }}</span>
                        </span>
                        <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full {{ $col['badge'] }}">{{ $col['items']->count() }}</span>
                    </h2>
                    <div class="space-y-3 flex-1">
                        @forelse($col['items'] as $item)
                            <a href="{{ $localeService->localizedUrl('feedback.show', ['slug' => $item->slug]) }}" class="block p-3.5 rounded-xl bg-background-light dark:bg-background-dark border border-border-light dark:border-border-dark hover:border-primary transition-colors">
                                <p class="text-sm font-semibold text-heading-light dark:text-heading-dark">{{ $item->title }}</p>
                                <div class="flex items-center justify-between mt-2 text-xs text-text-light dark:text-text-dark">
                                    <span>▲ {{ $item->vote_count }} {{ $localeService->currentLocale() === 'en' ? \Illuminate\Support\Str::plural('vote', $item->vote_count) : __('seo.feedback_ui.votes_label') }}</span>
                                    <span>💬 {{ $item->comment_count ?? 0 }}</span>
                                </div>
                            </a>
                        @empty
                            <div class="rounded-xl border border-dashed border-border-light dark:border-border-dark p-6 text-center h-full flex flex-col items-center justify-center">
                                <span class="material-symbols-outlined text-3xl text-text-light dark:text-text-dark opacity-40 mb-2">{{ $col['emptyIcon'] }}</span>
                                <p class="text-xs text-text-light dark:text-text-dark leading-relaxed">{{ $col['emptyText'] }}</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Community-Driven Message -->
        <div class="bg-card-light dark:bg-card-dark rounded-2xl border border-border-light dark:border-border-dark p-8 md:p-10 text-center shadow-lg">
            <div class="w-16 h-16 mx-auto mb-5 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-2xl flex items-center justify-center shadow-md">
                <span class="material-symbols-outlined text-white text-3xl">groups</span>
            </div>

            <h2 class="text-2xl font-bold text-heading-light dark:text-heading-dark mb-3">
                {{ __('seo.feedback_ui.shaped_by_you_title') }}
            </h2>

            <p class="text-base text-text-light dark:text-text-dark max-w-xl mx-auto mb-6 leading-relaxed">
                {{ __('seo.feedback_ui.shaped_by_you_desc') }}
            </p>

            <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                <a href="{{ $feedbackIndexUrl }}" class="inline-flex items-center gap-2 bg-gradient-to-r from-blue-500 to-indigo-600 text-white font-semibold px-6 py-3 rounded-xl hover:shadow-lg transition-all duration-200 hover:scale-105">
                    <span class="material-symbols-outlined">lightbulb</span>
                    {{ __('seo.feedback_ui.submit_ideas_cta') }}
                </a>
                <a href="{{ $feedbackIndexUrl }}?sort=popular" class="inline-flex items-center gap-2 bg-gray-100 dark:bg-gray-700 text-heading-light dark:text-heading-dark font-semibold px-6 py-3 rounded-xl hover:bg-gray-200 dark:hover:bg-gray-600 transition-all duration-200">
                    <span class="material-symbols-outlined">trending_up</span>
                    {{ __('seo.feedback_ui.top_requests_cta') }}
                </a>
            </div>
        </div>
    </div>
</div>
