<x-filament-panels::page>
    {{-- KPI Strip --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="rounded-xl p-4 bg-white dark:bg-[#101726] border border-gray-200 dark:border-white/10">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Yayındaki Blog Yazıları</p>
            <p class="text-2xl font-bold font-mono mt-1 text-gray-900 dark:text-white">{{ number_format($stats['published_posts']) }}</p>
        </div>
        <div class="rounded-xl p-4 bg-white dark:bg-[#101726] border border-gray-200 dark:border-white/10">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Aktif Site/Panel Görselleri</p>
            <p class="text-2xl font-bold font-mono mt-1 text-indigo-500">{{ number_format($stats['visual_assets']) }}</p>
        </div>
        <div class="rounded-xl p-4 bg-white dark:bg-[#101726] border border-gray-200 dark:border-white/10">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Aktif 301 Yönlendirme</p>
            <p class="text-2xl font-bold font-mono mt-1 text-emerald-500">{{ number_format($stats['active_redirects']) }}</p>
        </div>
        <div class="rounded-xl p-4 bg-white dark:bg-[#101726] border border-gray-200 dark:border-white/10">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Çözülmemiş 404 Kaydı</p>
            <p class="text-2xl font-bold font-mono mt-1 {{ $stats['unresolved_404'] > 0 ? 'text-amber-500' : 'text-emerald-500' }}">{{ number_format($stats['unresolved_404']) }}</p>
        </div>
    </div>

    {{-- Live Technical SEO & GEO Endpoints --}}
    <div class="rounded-xl p-4 mb-6 bg-white dark:bg-[#101726] border border-gray-200 dark:border-white/10 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">
            <x-heroicon-o-globe-alt class="h-5 w-5 text-indigo-500" />
            <span>Canlı SEO & GEO Uç Noktaları</span>
        </div>
        <div class="flex flex-wrap gap-2">
            @foreach($endpoints as $ep)
                <a href="{{ $ep['url'] }}" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-mono bg-gray-100 dark:bg-white/5 hover:bg-indigo-500/15 text-gray-700 dark:text-gray-200 border border-gray-200 dark:border-white/10 transition">
                    {{ $ep['label'] }}
                    <x-heroicon-o-arrow-top-right-on-square class="h-3.5 w-3.5 opacity-70" />
                </a>
            @endforeach
        </div>
    </div>

    {{-- Settings Form --}}
    <form wire:submit="saveSettings" class="space-y-6 mb-8">
        {{ $this->form }}

        <div class="flex justify-end">
            <x-filament::button type="submit" icon="heroicon-o-check" size="lg">
                SEO & Otonom Ayarları Kaydet
            </x-filament::button>
        </div>
    </form>

    {{-- Recent Autonomous Runs Log --}}
    <x-filament::section heading="Otonom Blog Çalışma Günlüğü (Son 15 Koşu)" icon="heroicon-o-clock">
        @if($logs->isEmpty())
            <p class="text-sm text-gray-500 dark:text-gray-400 py-4 text-center">
                Henüz otonom blog koşusu yok. Yukarıdan AI anahtarınızı kaydedip "Şimdi Otomatik Yazı Üret &amp; Yayınla" ile test edebilirsiniz.
            </p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-white/10 text-xs uppercase text-gray-500 dark:text-gray-400">
                            <th class="py-2.5 pr-4">Durum</th>
                            <th class="py-2.5 pr-4">Başlık / Özet</th>
                            <th class="py-2.5 pr-4">Model</th>
                            <th class="py-2.5 pr-4">Kelime / Görsel</th>
                            <th class="py-2.5 pr-4">IndexNow</th>
                            <th class="py-2.5">Tarih</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200/70 dark:divide-white/5">
                        @foreach($logs as $log)
                            <tr>
                                <td class="py-3 pr-4">
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-semibold
                                        {{ $log->status === 'OK' ? 'bg-emerald-500/15 text-emerald-400' : ($log->status === 'WARN' ? 'bg-amber-500/15 text-amber-400' : 'bg-rose-500/15 text-rose-400') }}">
                                        {{ $log->status }}
                                    </span>
                                </td>
                                <td class="py-3 pr-4">
                                    @if($log->slug && $log->status === 'OK')
                                        <a href="{{ route('blog.show', $log->slug) }}" target="_blank" class="font-semibold text-indigo-400 hover:underline">
                                            {{ $log->title }}
                                        </a>
                                    @else
                                        <span class="font-medium text-gray-800 dark:text-gray-200">{{ $log->title ?: '-' }}</span>
                                    @endif
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $log->summary }}</p>
                                </td>
                                <td class="py-3 pr-4 font-mono text-xs text-gray-600 dark:text-gray-300">{{ $log->model_used ?: '-' }}</td>
                                <td class="py-3 pr-4 font-mono text-xs text-gray-600 dark:text-gray-300">
                                    {{ number_format($log->word_count) }}w • {{ $log->visuals_embedded }} görsel
                                </td>
                                <td class="py-3 pr-4 text-xs">
                                    {{ $log->indexnow_sent ? '✓ Gönderildi' : '—' }}
                                </td>
                                <td class="py-3 text-xs text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                    {{ $log->created_at?->diffForHumans() }}
                                    @if($log->duration_ms)
                                        <span class="font-mono opacity-70">({{ round($log->duration_ms / 1000, 1) }}s)</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
