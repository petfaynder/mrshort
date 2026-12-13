<?php

namespace App\Filament\Resources\DashboardResource\Pages;

use App\Filament\Widgets\AdminExecutiveStatsWidget;
use App\Filament\Widgets\PendingWithdrawalsTriageWidget;
use App\Filament\Widgets\SystemHealthWidget;
use App\Filament\Widgets\TrafficAndEarningsChartWidget;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Support\Facades\Artisan;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?string $navigationLabel = 'Komuta Merkezi';

    protected static ?string $title = 'Komuta Merkezi';

    protected static ?int $navigationSort = -10;

    public function getColumns(): int | string | array
    {
        return [
            'default' => 1,
            'md' => 2,
            'xl' => 3,
        ];
    }

    public function getWidgets(): array
    {
        return [
            AdminExecutiveStatsWidget::class,
            TrafficAndEarningsChartWidget::class,
            SystemHealthWidget::class,
            PendingWithdrawalsTriageWidget::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('clear_cache')
                ->label('Önbelleği Temizle')
                ->icon('heroicon-o-arrow-path')
                ->color('gray')
                ->action(function (): void {
                    Artisan::call('cache:clear');
                    Notification::make()
                        ->title('Uygulama önbelleği temizlendi')
                        ->success()
                        ->send();
                }),
            Action::make('user_dashboard')
                ->label('Yayıncı Paneli')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('primary')
                ->url(route('dashboard'))
                ->openUrlInNewTab(),
        ];
    }
}
