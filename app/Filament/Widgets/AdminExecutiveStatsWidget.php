<?php

namespace App\Filament\Widgets;

use App\Models\DmcaComplaint;
use App\Models\Link;
use App\Models\LinkClick;
use App\Models\Ticket;
use App\Models\User;
use App\Models\WithdrawalRequest;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;

class AdminExecutiveStatsWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected int | string | array $columnSpan = 'full';

    protected function getStats(): array
    {
        $data = Cache::remember('admin_exec_stats_v2', 60, function () {
            $todayStart = today()->startOfDay();
            $todayEnd = today()->endOfDay();

            $todayClicks = LinkClick::whereBetween('created_at', [$todayStart, $todayEnd])->count();
            $todayBots = LinkClick::whereBetween('created_at', [$todayStart, $todayEnd])
                ->where('is_bot', true)
                ->count();
            $botRate = $todayClicks > 0 ? round(($todayBots / $todayClicks) * 100, 1) : 0;

            // 7-day click sparkline using composite-index-friendly range queries
            $sparkline = [];
            for ($i = 6; $i >= 0; $i--) {
                $day = today()->subDays($i);
                $sparkline[] = LinkClick::whereBetween('created_at', [
                    $day->copy()->startOfDay(),
                    $day->copy()->endOfDay(),
                ])->count();
            }

            $totalLinkEarnings = (float) User::sum('link_earnings');
            $totalReferralEarnings = (float) User::sum('referral_earnings');
            $totalOwed = $totalLinkEarnings + $totalReferralEarnings;

            $todayPayoutAccrued = (float) LinkClick::whereBetween('created_at', [$todayStart, $todayEnd])
                ->where('is_skipped', false)
                ->selectRaw('COALESCE(SUM((cpm_rate / 1000) + COALESCE(bonus_amount, 0)), 0) as total')
                ->value('total');

            $pendingWithdrawalSum = (float) WithdrawalRequest::where('status', 'pending')->sum('amount');
            $pendingWithdrawalCount = WithdrawalRequest::where('status', 'pending')->count();
            $flaggedWithdrawalCount = WithdrawalRequest::where('status', 'pending')->where('is_flagged', true)->count();

            $totalUsers = User::count();
            $todayUsers = User::whereBetween('created_at', [$todayStart, $todayEnd])->count();
            $openTickets = Ticket::where('status', 'open')->count();
            $pendingDmca = DmcaComplaint::where('status', 'pending')->count();
            $totalLinks = Link::count();

            return compact(
                'todayClicks',
                'botRate',
                'sparkline',
                'totalOwed',
                'todayPayoutAccrued',
                'pendingWithdrawalSum',
                'pendingWithdrawalCount',
                'flaggedWithdrawalCount',
                'totalUsers',
                'todayUsers',
                'openTickets',
                'pendingDmca',
                'totalLinks'
            );
        });

        return [
            Stat::make('Bugünkü Tıklama', number_format($data['todayClicks']))
                ->description("Bot oranı: %{$data['botRate']} • Toplam " . number_format($data['totalLinks']) . ' link')
                ->descriptionIcon($data['botRate'] > 25 ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-cursor-arrow-rays')
                ->chart($data['sparkline'])
                ->color($data['botRate'] > 25 ? 'warning' : 'success'),

            Stat::make('Yayıncı Bakiye Yükü', '$' . number_format($data['totalOwed'], 2))
                ->description('Bugün biriken: +$' . number_format($data['todayPayoutAccrued'], 2))
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('info'),

            Stat::make('Bekleyen Çekimler', '$' . number_format($data['pendingWithdrawalSum'], 2))
                ->description("{$data['pendingWithdrawalCount']} talep • {$data['flaggedWithdrawalCount']} işaretli risk")
                ->descriptionIcon($data['flaggedWithdrawalCount'] > 0 ? 'heroicon-m-shield-exclamation' : 'heroicon-m-clock')
                ->color($data['flaggedWithdrawalCount'] > 0 ? 'danger' : 'warning')
                ->url(route('filament.admin.resources.withdrawal-requests.index')),

            Stat::make('Kullanıcılar & Operasyon', number_format($data['totalUsers']))
                ->description("+{$data['todayUsers']} bugün • {$data['openTickets']} ticket • {$data['pendingDmca']} DMCA")
                ->descriptionIcon('heroicon-m-users')
                ->color(($data['openTickets'] + $data['pendingDmca']) > 0 ? 'primary' : 'success')
                ->url(route('filament.admin.resources.users.index')),
        ];
    }
}
