@props(['message', 'user', 'timestamp', 'is_admin'])

<div class="flex items-start {{ $is_admin ? 'justify-end' : 'justify-start' }}">
    <div class="flex items-start gap-3 max-w-[85%] {{ $is_admin ? 'flex-row-reverse' : '' }}">
        <div class="flex-shrink-0">
            <div class="w-9 h-9 rounded-full flex items-center justify-center font-bold text-xs text-white shadow {{ $is_admin ? 'bg-emerald-600' : 'bg-indigo-600' }}">
                {{ $is_admin ? 'A' : strtoupper(substr($user->name ?? 'U', 0, 1)) }}
            </div>
        </div>

        <div class="flex flex-col {{ $is_admin ? 'items-end' : 'items-start' }}">
            <div class="px-4 py-3 rounded-xl shadow-sm {{ $is_admin ? 'bg-emerald-600 text-white' : 'bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-900 dark:text-gray-100' }}">
                <p class="text-xs font-bold mb-1 {{ $is_admin ? 'text-emerald-100' : 'text-indigo-600 dark:text-indigo-400' }}">
                    {{ $is_admin ? 'Yönetici' : ($user->name ?? 'Kullanıcı') }}
                </p>
                <p class="text-sm leading-relaxed whitespace-pre-wrap">{{ $message }}</p>
            </div>
            <span class="text-xs mt-1 px-1 text-gray-500 dark:text-gray-400">
                {{ $timestamp?->format('d M Y, H:i') }}
            </span>
        </div>
    </div>
</div>
