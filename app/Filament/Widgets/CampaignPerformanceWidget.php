<?php

namespace App\Filament\Widgets;

use App\Models\LinkClick;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class CampaignPerformanceWidget extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?string $heading = 'Kampanya Performans Analitiği';

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    protected static bool $isDiscovered = false;

    public function getDescription(): ?string
    {
        return 'Son 30 gündeki reklam gösterim ve geçerli tıklama trendleri';
    }

    protected function getData(): array
    {
        $startDate = Carbon::parse($this->filters['startDate'] ?? now()->subDays(29)->toDateString())->startOfDay();
        $endDate = Carbon::parse($this->filters['endDate'] ?? now()->toDateString())->endOfDay();

        $rows = LinkClick::query()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('
                DATE(created_at) as d,
                COUNT(*) as impressions,
                SUM(CASE WHEN is_bot = false AND is_skipped = false AND cpm_rate > 0 THEN 1 ELSE 0 END) as paid_clicks
            ')
            ->groupBy('d')
            ->orderBy('d')
            ->get()
            ->keyBy('d');

        $labels = [];
        $impressions = [];
        $clicks = [];

        $cursor = $startDate->copy()->startOfDay();
        while ($cursor->lte($endDate)) {
            $key = $cursor->format('Y-m-d');
            $row = $rows->get($key);
            $labels[] = $cursor->format('d M');
            $impressions[] = (int) ($row->impressions ?? 0);
            $clicks[] = (int) ($row->paid_clicks ?? 0);
            $cursor->addDay();
        }

        return [
            'datasets' => [
                [
                    'label' => 'Toplam Gösterim',
                    'data' => $impressions,
                    'borderColor' => 'rgb(59, 130, 246)',
                    'backgroundColor' => 'rgba(59, 130, 246, 0.1)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
                [
                    'label' => 'Ödenen Dönüşüm',
                    'data' => $clicks,
                    'borderColor' => 'rgb(16, 185, 129)',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.1)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
