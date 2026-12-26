<?php

namespace App\Filament\Resources\LinkClickResource\Widgets;

use App\Models\LinkClick;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ClickStatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $metrics = cache()->remember('admin_click_stats_overview_v2', 120, function () {
            $agg = LinkClick::query()
                ->selectRaw('
                    COUNT(*) as total_clicks,
                    SUM(CASE WHEN cpm_rate > 0 AND is_skipped = false AND (is_bot = false OR is_bot IS NULL) THEN 1 ELSE 0 END) as paid_clicks,
                    SUM(CASE WHEN is_skipped = true THEN 1 ELSE 0 END) as sampled_out,
                    COALESCE(SUM(CASE WHEN cpm_rate > 0 AND is_skipped = false THEN (cpm_rate / 1000) + COALESCE(bonus_amount, 0) ELSE 0 END), 0) as total_earnings,
                    COALESCE(AVG(CASE WHEN cpm_rate > 0 AND is_skipped = false THEN cpm_rate ELSE NULL END), 0) as avg_cpm
                ')
                ->first();

            $total = (int) ($agg->total_clicks ?? 0);
            $paid = (int) ($agg->paid_clicks ?? 0);
            $sampled = (int) ($agg->sampled_out ?? 0);
            $avgCpm = (float) ($agg->avg_cpm ?? 0);

            return [
                'total' => $total,
                'paid' => $paid,
                'sampled' => $sampled,
                'earnings' => (float) ($agg->total_earnings ?? 0),
                'lost' => ($sampled * $avgCpm) / 1000,
            ];
        });

        return [
            Stat::make('Toplam Gösterim', number_format($metrics['total']))
                ->description('Kaydedilen tüm tıklamalar')
                ->icon('heroicon-o-eye')
                ->color('primary'),

            Stat::make('Ödenen Gösterim', number_format($metrics['paid']))
                ->description(($metrics['total'] > 0 ? round(($metrics['paid'] / $metrics['total']) * 100, 1) : 0) . '% geçerli oran')
                ->icon('heroicon-o-check-circle')
                ->color('success'),

            Stat::make('Örnekleme Dışı', number_format($metrics['sampled']))
                ->description('Click reduction ile filtrelenen')
                ->icon('heroicon-o-funnel')
                ->color('warning'),

            Stat::make('Yayıncı Kazancı', '$' . number_format($metrics['earnings'], 4))
                ->description('VIP & Telegram bonusları dahil')
                ->icon('heroicon-o-banknotes')
                ->color('success'),

            Stat::make('Tasarruf Edilen', '$' . number_format($metrics['lost'], 4))
                ->description('Örnekleme ile korunan bütçe')
                ->icon('heroicon-o-arrow-trending-down')
                ->color('warning'),
        ];
    }
}
