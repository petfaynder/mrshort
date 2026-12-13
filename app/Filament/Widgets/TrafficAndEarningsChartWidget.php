<?php

namespace App\Filament\Widgets;

use App\Models\LinkClick;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Cache;

class TrafficAndEarningsChartWidget extends ChartWidget
{
    protected static ?string $heading = 'Trafik & Yayıncı Kazanç Trendi';

    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = [
        'md' => 2,
        'xl' => 2,
    ];

    public ?string $filter = '14';

    protected function getFilters(): ?array
    {
        return [
            '7' => 'Son 7 Gün',
            '14' => 'Son 14 Gün',
            '30' => 'Son 30 Gün',
        ];
    }

    protected function getData(): array
    {
        $days = (int) ($this->filter ?? 14);
        $cacheKey = "admin_traffic_earnings_chart_{$days}";

        return Cache::remember($cacheKey, 120, function () use ($days) {
            $startDate = Carbon::today()->subDays($days - 1);

            $rows = LinkClick::query()
                ->selectRaw('DATE(created_at) as day, COUNT(*) as total_clicks, SUM(CASE WHEN is_bot = 0 AND is_skipped = 0 THEN 1 ELSE 0 END) as valid_clicks, COALESCE(SUM(CASE WHEN is_skipped = 0 THEN (cpm_rate / 1000) + COALESCE(bonus_amount, 0) ELSE 0 END), 0) as earnings')
                ->where('created_at', '>=', $startDate)
                ->groupBy('day')
                ->orderBy('day')
                ->get()
                ->keyBy('day');

            $labels = [];
            $clicks = [];
            $validClicks = [];

            for ($i = 0; $i < $days; $i++) {
                $date = $startDate->copy()->addDays($i);
                $key = $date->format('Y-m-d');
                $row = $rows->get($key);

                $labels[] = $date->format('d M');
                $clicks[] = (int) ($row->total_clicks ?? 0);
                $validClicks[] = (int) ($row->valid_clicks ?? 0);
            }

            return [
                'datasets' => [
                    [
                        'label' => 'Toplam Tıklama',
                        'data' => $clicks,
                        'borderColor' => '#6366f1',
                        'backgroundColor' => 'rgba(99, 102, 241, 0.14)',
                        'fill' => true,
                        'tension' => 0.35,
                    ],
                    [
                        'label' => 'Geçerli (Ödenen) Tıklama',
                        'data' => $validClicks,
                        'borderColor' => '#10b981',
                        'backgroundColor' => 'rgba(16, 185, 129, 0.10)',
                        'fill' => true,
                        'tension' => 0.35,
                    ],
                ],
                'labels' => $labels,
            ];
        });
    }

    protected function getType(): string
    {
        return 'line';
    }
}
