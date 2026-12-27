@php
    $localeService = app(\App\Services\Seo\SeoLocaleService::class);
@endphp
<div class="py-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @if (session()->has('message'))
            <div class="mb-6 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 px-4 py-3 text-sm font-medium flex items-center gap-2.5">
                <span class="material-symbols-outlined text-lg">check_circle</span>
                <span>{{ session('message') }}</span>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
            <!-- Left Sidebar (Metadata & Actions) -->
            <div class="lg:col-span-1 space-y-6">
                 <div>
                   <a href="{{ $localeService->localizedUrl('feedback.index') }}" class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-white flex items-center gap-2 mb-4 text-sm font-medium">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
                        {{ __('seo.feedback_ui.back_to_feedback') }}
                   </a>
                </div>

                <!-- Big Vote Button -->
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-6 border border-gray-100 dark:border-gray-700 text-center">
                    <button type="button" wire:click="vote" class="w-full flex flex-col items-center justify-center p-4 rounded-xl border-2 transition-all duration-200 cursor-pointer {{ $post->isVotedBy(auth()->user()) ? 'bg-blue-50 border-blue-500 text-blue-600 dark:bg-blue-900/20 dark:text-blue-400' : 'bg-gray-50 border-gray-200 text-gray-500 hover:border-blue-300 hover:bg-blue-50 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 mb-1" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M14.707 12.707a1 1 0 01-1.414 0L10 9.414l-3.293 3.293a1 1 0 01-1.414-1.414l4-4a1 1 0 011.414 0l4 4a1 1 0 010 1.414z" clip-rule="evenodd" />
                        </svg>
                        <span class="text-3xl font-bold tabular-nums">{{ $post->vote_count }}</span>
                        <span class="text-xs uppercase tracking-wider font-semibold mt-1">{{ __('seo.feedback_ui.votes_label') }}</span>
                    </button>
                    <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">
                        {{ $post->isVotedBy(auth()->user()) ? __('seo.feedback_ui.voted_status') : (auth()->check() ? __('seo.feedback_ui.click_to_vote') : __('seo.feedback_ui.signin_to_vote')) }}
                    </p>
                </div>

                <!-- Status & Info -->
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-6 border border-gray-100 dark:border-gray-700 space-y-4">
                     <div>
                        <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider">{{ __('seo.feedback_ui.status_heading') }}</span>
                        @php
                            $colors = [
                                'review' => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
                                'planned' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300',
                                'in_progress' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300',
                                'completed' => 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300',
                                'declined' => 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300',
                            ];
                            $statusLabels = [
                                'review' => __('seo.feedback_ui.status_review'),
                                'planned' => __('seo.feedback_ui.status_planned'),
                                'in_progress' => __('seo.feedback_ui.status_in_progress'),
                                'completed' => __('seo.feedback_ui.status_completed'),
                                'declined' => __('seo.feedback_ui.status_declined'),
                            ];
                            $statusColor = $colors[$post->status] ?? 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300';
                            $label = $statusLabels[$post->status] ?? ucwords(str_replace('_', ' ', (string) $post->status));
                        @endphp
                        <div class="mt-1">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $statusColor }}">
                                {{ $label }}
                            </span>
                        </div>
                     </div>

                     <div>
                        <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider">{{ __('seo.feedback_ui.submitted_by') }}</span>
                        <div class="mt-1 flex items-center gap-2">
                             <div class="h-6 w-6 rounded-full bg-gray-200 dark:bg-gray-700 flex items-center justify-center text-xs font-bold text-gray-600 dark:text-gray-300">
                                {{ strtoupper(substr($post->user?->name ?? 'C', 0, 1)) }}
                             </div>
                             <span class="text-sm text-gray-900 dark:text-white">{{ $post->user?->name ?? __('seo.feedback_ui.anonymous') }}</span>
                        </div>
                        <div class="text-xs text-gray-400 mt-0.5">{{ $post->created_at?->diffForHumans() }}</div>
                     </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="lg:col-span-3 space-y-8">
                <!-- Post Content -->
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-8 border border-gray-100 dark:border-gray-700">
                    <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-4">{{ $post->title }}</h1>
                    <div class="prose dark:prose-invert max-w-none text-gray-700 dark:text-gray-300 whitespace-pre-line">
                        {{ $post->description }}
                    </div>
                </div>

                <!-- Admin Official Response -->
                @if($post->comments->where('is_official_response', true)->count() > 0)
                    <div class="bg-blue-50 dark:bg-blue-900/20 rounded-lg p-6 border border-blue-100 dark:border-blue-800 space-y-3">
                        <div class="flex items-center gap-2 text-blue-700 dark:text-blue-400 font-semibold">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            {{ __('seo.feedback_ui.official_response') }}
                        </div>
                        @foreach($post->comments->where('is_official_response', true) as $official)
                            <div class="text-sm text-blue-900 dark:text-blue-100">
                                {{ $official->body }}
                                <div class="text-xs text-blue-600/80 dark:text-blue-300/70 mt-1">— {{ $official->user?->name ?? 'MRShort Team' }}, {{ $official->created_at?->diffForHumans() }}</div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <!-- Comments Section -->
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700">
                    <div class="p-6 border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50 rounded-t-lg">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-white">{{ __('seo.feedback_ui.discussion_title') }} ({{ $post->comment_count ?? $post->comments->count() }})</h3>
                    </div>

                    <div class="p-6">
                        <!-- Comment List -->
                        <div class="space-y-6 mb-8">
                            @forelse($post->comments as $comment)
                                <div class="flex gap-4">
                                    <div class="flex-shrink-0">
                                         <div class="h-10 w-10 rounded-full bg-gray-200 dark:bg-gray-700 flex items-center justify-center font-bold text-gray-600 dark:text-gray-200">
                                            {{ strtoupper(substr($comment->user?->name ?? 'U', 0, 1)) }}
                                         </div>
                                    </div>
                                    <div class="flex-1">
                                        <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg p-4">
                                            <div class="flex items-center justify-between mb-2">
                                                <span class="font-medium text-gray-900 dark:text-white">{{ $comment->user?->name ?? __('seo.feedback_ui.anonymous') }}</span>
                                                <span class="text-xs text-gray-500 dark:text-gray-400">{{ $comment->created_at?->diffForHumans() }}</span>
                                            </div>
                                            <div class="text-gray-700 dark:text-gray-300 text-sm whitespace-pre-line">{{ $comment->body }}</div>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center text-gray-500 dark:text-gray-400 py-4">{{ __('seo.feedback_ui.no_comments') }}</div>
                            @endforelse
                        </div>

                        <!-- Post Comment Form or Guest Sign-In CTA -->
                        @auth
                            <form wire:submit.prevent="saveComment">
                                <div>
                                    <label for="comment" class="sr-only">{{ __('seo.feedback_ui.comment_placeholder') }}</label>
                                    <textarea wire:model="body" id="comment" rows="3" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white p-3" placeholder="{{ __('seo.feedback_ui.comment_placeholder') }}" required></textarea>
                                    @error('body') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                                </div>
                                <div class="mt-3 flex justify-end">
                                    <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 cursor-pointer">
                                        {{ __('seo.feedback_ui.post_comment_btn') }}
                                    </button>
                                </div>
                            </form>
                        @else
                            <div class="rounded-xl bg-gray-50 dark:bg-gray-700/40 border border-dashed border-gray-200 dark:border-gray-600 p-6 flex flex-col sm:flex-row items-center justify-between gap-4">
                                <div>
                                    <p class="font-semibold text-gray-900 dark:text-white text-sm">{{ __('seo.feedback_ui.signin_comment_title') }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ __('seo.feedback_ui.signin_comment_desc') }}</p>
                                </div>
                                <div class="flex items-center gap-3 shrink-0">
                                    <a href="{{ route('login') }}" class="inline-flex items-center px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition-colors">
                                        {{ __('seo.nav.login') }}
                                    </a>
                                    <a href="{{ route('register') }}" class="inline-flex items-center px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 text-sm font-medium transition-colors">
                                        {{ __('seo.nav.sign_up') }}
                                    </a>
                                </div>
                            </div>
                        @endauth
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
