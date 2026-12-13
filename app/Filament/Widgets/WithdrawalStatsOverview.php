<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use App\Models\User; // Kullanıcı bakiyeleri için User modelini kullanacağız
use App\Models\WithdrawalRequest; // Para çekme talepleri için WithdrawalRequest modelini kullanacağız
use Illuminate\Support\Facades\DB; // Veritabanı sorguları için

class WithdrawalStatsOverview extends BaseWidget
{
    protected static ?int $sort = 0; // Sayfanın en üstünde görünmesi için

    protected function getStats(): array
    {
        $stats = cache()->remember('admin_withdrawal_stats_overview', 60, function () {
            $linkEarnings = (float) User::sum('link_earnings');
            $referralEarnings = (float) User::sum('referral_earnings');

            return [
                'available' => $linkEarnings + $referralEarnings,
                'referral' => $referralEarnings,
                'pending' => (float) WithdrawalRequest::where('status', 'pending')->sum('amount'),
                'pending_count' => WithdrawalRequest::where('status', 'pending')->count(),
                'flagged_count' => WithdrawalRequest::where('status', 'pending')->where('is_flagged', true)->count(),
                'completed' => (float) WithdrawalRequest::where('status', 'completed')->sum('amount'),
            ];
        });

        return [
            Stat::make('Yayıncı Toplam Bakiye', '$' . number_format($stats['available'], 2))
                ->description('Link + Referans kullanılabilir bakiye')
                ->descriptionIcon('heroicon-m-wallet')
                ->color('info'),
            Stat::make('Referans Bakiyeleri', '$' . number_format($stats['referral'], 2))
                ->description('Yayıncıların referans kazançları')
                ->descriptionIcon('heroicon-m-user-group')
                ->color('primary'),
            Stat::make('Bekleyen Çekimler', '$' . number_format($stats['pending'], 2))
                ->description($stats['pending_count'] . ' talep (' . $stats['flagged_count'] . ' işaretli)')
                ->descriptionIcon('heroicon-m-clock')
                ->color($stats['flagged_count'] > 0 ? 'danger' : 'warning'),
            Stat::make('Toplam Ödenen', '$' . number_format($stats['completed'], 2))
                ->description('Tamamlanan para çekme toplamı')
                ->descriptionIcon('heroicon-m-check-badge')
                ->color('success'),
        ];
    }
}