<div>
    @auth
        <form wire:submit.prevent="save" class="space-y-4">
            @if (session()->has('message'))
                <div class="bg-green-50 text-green-700 p-3 rounded-lg mb-4 text-sm dark:bg-green-900/30 dark:text-green-300 flex items-center gap-2">
                    <span class="material-symbols-outlined text-lg">check_circle</span>
                    {{ session('message') }}
                </div>
            @endif

            <div>
                <label for="title" class="sr-only">{{ __('seo.feedback_ui.suggest_title') }}</label>
                <input
                    wire:model="title"
                    type="text"
                    id="title"
                    class="block w-full rounded-lg border-gray-200 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white p-3 transition-all duration-200 hover:border-gray-300"
                    placeholder="{{ __('seo.feedback_ui.title_placeholder') }}"
                    required
                >
                @error('title') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="description" class="sr-only">{{ __('seo.feedback_ui.suggest_title') }}</label>
                <textarea
                    wire:model="description"
                    id="description"
                    rows="4"
                    class="block w-full rounded-lg border-gray-200 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white p-3 transition-all duration-200 hover:border-gray-300 resize-none"
                    placeholder="{{ __('seo.feedback_ui.desc_placeholder') }}"
                    required
                ></textarea>
                @error('description') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
            </div>

            <button type="submit" class="btn-spin w-full flex justify-center items-center gap-2 py-3 px-4 border border-transparent rounded-lg shadow-sm text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-all duration-200 hover:shadow-md cursor-pointer">
                <span class="material-symbols-outlined btn-icon text-lg">send</span>
                {{ __('seo.feedback_ui.post_btn') }}
            </button>
        </form>
    @else
        <div class="rounded-xl bg-gray-50 dark:bg-gray-800/70 border border-dashed border-gray-200 dark:border-gray-700 p-4 text-center space-y-3">
            <p class="text-sm text-gray-600 dark:text-gray-300">
                {{ __('seo.feedback_ui.signin_suggest_prompt') }}
            </p>
            <a href="{{ route('login') }}" class="w-full inline-flex justify-center items-center gap-2 py-2.5 px-4 rounded-lg text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 transition-all shadow-sm">
                <span class="material-symbols-outlined text-base">login</span>
                {{ __('seo.feedback_ui.signin_suggest_btn') }}
            </a>
        </div>
    @endauth
</div>
