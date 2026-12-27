<x-filament-panels::page>
    {{-- KPI Strip --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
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
        <div class="rounded-xl p-4 bg-white dark:bg-[#101726] border border-gray-200 dark:border-white/10">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Son Teknik SEO Skoru</p>
            @if($latestAudit)
                <p class="text-2xl font-bold font-mono mt-1 {{ $latestAudit->overall_score >= 85 ? 'text-emerald-500' : ($latestAudit->overall_score >= 65 ? 'text-amber-500' : 'text-rose-500') }}">
                    {{ $latestAudit->overall_score }}/100
                </p>
                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                    {{ $latestAudit->pages_scanned }} sayfa • {{ $latestAudit->open_issues_count }} açık sorun
                </p>
            @else
                <p class="text-sm font-medium mt-2 text-gray-500 dark:text-gray-400">Henüz çalıştırılmadı</p>
            @endif
        </div>
    </div>

    {{-- Latest Technical SEO Audit Summary Card --}}
    @if($latestAudit)
        <x-filament::section heading="Son Teknik SEO Denetimi Özeti" icon="heroicon-o-shield-check" class="mb-6">
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 mb-4">
                @php
                    $scoreLabels = [
                        'meta' => ['label' => 'Meta Etiketler', 'max' => 20],
                        'content' => ['label' => 'İçerik & Hiyerarşi', 'max' => 20],
                        'media' => ['label' => 'Görsel & OG', 'max' => 15],
                        'schema' => ['label' => 'JSON-LD Şema', 'max' => 15],
                        'crawl' => ['label' => 'Tarama & 404/Link', 'max' => 15],
                        'compliance' => ['label' => 'Kalite & Uyum', 'max' => 15],
                    ];
                @endphp
                @foreach($scoreLabels as $dimKey => $meta)
                    @php $val = (int) ($latestAudit->scores[$dimKey] ?? 0); @endphp
                    <div class="rounded-lg p-3 bg-gray-50 dark:bg-white/[0.03] border border-gray-200 dark:border-white/10">
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">{{ $meta['label'] }}</p>
                        <p class="text-lg font-bold font-mono text-gray-900 dark:text-white mt-0.5">{{ $val }}/{{ $meta['max'] }}</p>
                    </div>
                @endforeach
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-gray-500 dark:text-gray-400">
                <span>
                    Kaynak: <strong class="text-gray-700 dark:text-gray-200">{{ strtoupper($latestAudit->trigger_source) }}</strong> •
                    Otomatik Onarılan: <strong class="text-emerald-500">{{ $latestAudit->auto_fixed_count }}</strong> •
                    Süre: <strong class="font-mono">{{ $latestAudit->duration_ms }} ms</strong>
                </span>
                <span>{{ $latestAudit->created_at?->diffForHumans() }}</span>
            </div>

            @php
                $auditIssues = is_array($latestAudit->issues) ? $latestAudit->issues : [];
            @endphp
            @if(!empty($auditIssues))
                <div class="mt-4 pt-4 border-t border-gray-200 dark:border-white/10 overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-white/10 uppercase text-gray-500 dark:text-gray-400">
                                <th class="py-2 pr-3">Durum</th>
                                <th class="py-2 pr-3">Önem</th>
                                <th class="py-2 pr-3">Boyut</th>
                                <th class="py-2 pr-3">Hedef</th>
                                <th class="py-2">Açıklama</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200/70 dark:divide-white/5">
                            @foreach($auditIssues as $issue)
                                <tr>
                                    <td class="py-2 pr-3 whitespace-nowrap">
                                        @if(!empty($issue['fixed']))
                                            <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-500/15 text-emerald-400">Onarıldı</span>
                                        @else
                                            <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-500/15 text-amber-400">Açık</span>
                                        @endif
                                    </td>
                                    <td class="py-2 pr-3 whitespace-nowrap font-mono">{{ $issue['severity'] ?? 'INFO' }}</td>
                                    <td class="py-2 pr-3 whitespace-nowrap font-mono">{{ $issue['dimension'] ?? '-' }}</td>
                                    <td class="py-2 pr-3 font-mono text-indigo-400">{{ $issue['target'] ?? '-' }}</td>
                                    <td class="py-2 text-gray-700 dark:text-gray-300">{{ $issue['message'] ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="mt-4 pt-3 border-t border-gray-200 dark:border-white/10 text-xs text-emerald-500 font-medium">
                    ✓ Açık teknik SEO bulgusu bulunmuyor (tüm kontroller temiz).
                </div>
            @endif
        </x-filament::section>
    @endif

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

    {{-- Topic Clusters Overview --}}
    <x-filament::section heading="Konu Kümeleri (Topic Clusters & Otorite Haritası)" icon="heroicon-o-squares-2x2" class="mb-8">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-white/10 text-xs uppercase text-gray-500 dark:text-gray-400">
                        <th class="py-2.5 pr-4">Konu Kümesi</th>
                        <th class="py-2.5 pr-4">Ana Rehber (Pillar)</th>
                        <th class="py-2.5 pr-4">Destek Yazıları</th>
                        <th class="py-2.5">Toplam Yazı</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200/70 dark:divide-white/5">
                    @foreach($clusters as $cluster)
                        <tr>
                            <td class="py-3 pr-4">
                                <span class="font-semibold text-gray-900 dark:text-white">{{ $cluster['label'] }}</span>
                                <span class="block text-xs font-mono text-gray-500 dark:text-gray-400">{{ $cluster['key'] }}</span>
                            </td>
                            <td class="py-3 pr-4">
                                @if($cluster['pillar'])
                                    <a href="{{ $cluster['pillar']['url'] ?? route('blog.show', $cluster['pillar']['slug']) }}" target="_blank" class="text-indigo-400 hover:underline font-medium">
                                        {{ $cluster['pillar']['title'] }}
                                    </a>
                                @else
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-amber-500/15 text-amber-400">
                                        Pillar Bekleniyor
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 pr-4 font-mono text-xs text-gray-700 dark:text-gray-300">
                                {{ $cluster['supports_count'] }} destek yazısı
                            </td>
                            <td class="py-3 font-mono text-xs font-semibold text-gray-900 dark:text-white">
                                {{ $cluster['total_posts'] }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::section>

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
                                        @php
                                            $logLocale = strtolower(trim((string) (data_get($log->details, 'locale') ?: 'en')));
                                            $logHref = data_get($log->details, 'url')
                                                ?: (($logLocale !== '' && $logLocale !== 'en')
                                                    ? url("/{$logLocale}/blog/{$log->slug}")
                                                    : route('blog.show', $log->slug));
                                        @endphp
                                        <a href="{{ $logHref }}" target="_blank" class="font-semibold text-indigo-400 hover:underline">
                                            {{ $log->title }}
                                        </a>
                                    @else
                                        <span class="font-medium text-gray-800 dark:text-gray-200">{{ $log->title ?: '-' }}</span>
                                    @endif
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $log->summary }}</p>
                                </td>
                                <td class="py-3 pr-4 font-mono text-xs text-gray-600 dark:text-gray-300">{{ $log->model_used ?: '-' }}</td>
                                <td class="py-3 pr-4 font-mono text-xs text-gray-600 dark:text-gray-300">
                                    {{ number_format($log->word_count) }} kelime • {{ $log->visuals_embedded }} görsel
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
