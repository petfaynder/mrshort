<x-user-dashboard-layout>
    <div class="max-w-4xl mx-auto space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-heading-light dark:text-heading-dark">{{ __('Profile Settings') }}</h1>
                <p class="text-sm text-text-light dark:text-text-dark mt-1">Manage your profile information, password security, and account deletion settings.</p>
            </div>
            <a href="{{ route('user.settings') }}"
               class="inline-flex items-center gap-1.5 text-sm font-semibold text-primary hover:underline">
                <span class="material-symbols-outlined text-base">tune</span>
                <span>Account &amp; Payout Settings</span>
            </a>
        </div>

        <div class="p-6 sm:p-8 bg-card-light dark:bg-card-dark border border-border-light dark:border-border-dark shadow-sm rounded-xl">
            <div class="max-w-xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <div class="p-6 sm:p-8 bg-card-light dark:bg-card-dark border border-border-light dark:border-border-dark shadow-sm rounded-xl">
            <div class="max-w-xl">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        <div class="p-6 sm:p-8 bg-card-light dark:bg-card-dark border border-border-light dark:border-border-dark shadow-sm rounded-xl">
            <div class="max-w-xl">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</x-user-dashboard-layout>
