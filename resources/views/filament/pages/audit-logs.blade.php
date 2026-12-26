<x-filament-panels::page>
    @php
        $todayRange = [today()->startOfDay(), today()->endOfDay()];
    @endphp
    <div class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow">
                <div class="text-sm text-gray-500 dark:text-gray-400">Toplam Kayıt</div>
                <div class="text-2xl font-bold text-gray-900 dark:text-white">
                    {{ number_format(\App\Models\AuditLog::count()) }}
                </div>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow">
                <div class="text-sm text-gray-500 dark:text-gray-400">Bugünkü İşlemler</div>
                <div class="text-2xl font-bold text-primary-600">
                    {{ number_format(\App\Models\AuditLog::whereBetween('created_at', $todayRange)->count()) }}
                </div>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow">
                <div class="text-sm text-gray-500 dark:text-gray-400">Başarısız Girişler (Bugün)</div>
                <div class="text-2xl font-bold text-danger-600">
                    {{ number_format(\App\Models\AuditLog::where('action', 'login_failed')->whereBetween('created_at', $todayRange)->count()) }}
                </div>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow">
                <div class="text-sm text-gray-500 dark:text-gray-400">Çekim İşlemleri (Bugün)</div>
                <div class="text-2xl font-bold text-success-600">
                    {{ number_format(\App\Models\AuditLog::where('action', 'like', 'withdrawal%')->whereBetween('created_at', $todayRange)->count()) }}
                </div>
            </div>
        </div>

        {{ $this->table }}
    </div>
</x-filament-panels::page>
