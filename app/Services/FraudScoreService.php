<?php

namespace App\Services;

use App\Models\WithdrawalRequest;
use Illuminate\Support\Collection;

class FraudScoreService
{
    /**
     * Calculate fraud score (0-100) using SQL aggregates (O(1) memory even for 1M+ clicks).
     */
    public function calculate(WithdrawalRequest $withdrawal): array
    {
        $baseQuery = $withdrawal->clicks();
        $total = (int) (clone $baseQuery)->count();

        if ($total === 0) {
            return [
                'score' => 0,
                'is_flagged' => false,
                'flag_reason' => null,
                'metrics' => [],
                'summary' => [
                    'total_clicks' => 0,
                    'bot_clicks' => 0,
                    'unique_ips' => 0,
                    'unique_countries' => 0,
                ],
            ];
        }

        $metrics = [];
        $flagReasons = [];

        // Single aggregate pass for core counts (ANSI SQL boolean check)
        $agg = (clone $baseQuery)->selectRaw("
            SUM(CASE WHEN is_bot = true THEN 1 ELSE 0 END) as bot_count,
            COUNT(DISTINCT ip_address) as unique_ips,
            COUNT(DISTINCT country_id) as unique_countries,
            COUNT(DISTINCT device_type) as unique_devices,
            SUM(CASE WHEN referrer IS NULL OR referrer = '' OR referrer IN ('Direct Access', 'Doğrudan Erişim') THEN 1 ELSE 0 END) as direct_count
        ")->first();

        $botCount = (int) ($agg->bot_count ?? 0);
        $uniqueIps = (int) ($agg->unique_ips ?? 0);
        $uniqueCountries = (int) ($agg->unique_countries ?? 0);
        $deviceTypes = (int) ($agg->unique_devices ?? 0);
        $directAccess = (int) ($agg->direct_count ?? 0);

        // 1. Bot Ratio (30%)
        $botRatio = $botCount / $total;
        $botScore = min($botRatio * 100, 30);
        $metrics['bot_ratio'] = [
            'value' => round($botRatio * 100, 1),
            'count' => $botCount,
            'score' => round($botScore, 1),
            'max' => 30,
        ];

        if ($botRatio > 0.5) {
            $flagReasons[] = 'Bot ratio too high: ' . round($botRatio * 100, 1) . '%';
        }

        // 2. IP Duplication (25%)
        $ipDuplicateRatio = 1 - ($uniqueIps / $total);
        $ipScore = $ipDuplicateRatio * 25;
        $metrics['ip_duplicate'] = [
            'value' => round($ipDuplicateRatio * 100, 1),
            'unique_ips' => $uniqueIps,
            'score' => round($ipScore, 1),
            'max' => 25,
        ];

        if ($uniqueIps / $total < 0.1 && $total > 100) {
            $flagReasons[] = 'Unique IP ratio too low: ' . round(($uniqueIps / $total) * 100, 1) . '%';
        }

        // 3. Country Diversity (15%)
        $topCountryCount = (int) ((clone $baseQuery)
            ->selectRaw('COUNT(*) as cnt')
            ->groupBy('country_id')
            ->orderByDesc('cnt')
            ->limit(1)
            ->value('cnt') ?? 0);
        $topCountryRatio = $topCountryCount / $total;

        $countryScore = match (true) {
            $uniqueCountries < 3 && $total > 100 => 15,
            $uniqueCountries < 5 && $total > 200 => 10,
            default => 0,
        };
        $metrics['country_diversity'] = [
            'unique_countries' => $uniqueCountries,
            'top_country_ratio' => round($topCountryRatio * 100, 1),
            'score' => $countryScore,
            'max' => 15,
        ];

        if ($topCountryRatio > 0.95 && $total > 100) {
            $flagReasons[] = 'Too much traffic from single country: ' . round($topCountryRatio * 100, 1) . '%';
        }

        // 4. Referrer Quality (15%)
        $directRatio = $directAccess / $total;
        $referrerScore = match (true) {
            $directRatio > 0.9 => 15,
            $directRatio > 0.7 => 10,
            $directRatio > 0.5 => 5,
            default => 0,
        };
        $metrics['referrer_quality'] = [
            'direct_ratio' => round($directRatio * 100, 1),
            'direct_count' => $directAccess,
            'score' => $referrerScore,
            'max' => 15,
        ];

        // 5. Time Distribution (10%) — driver-agnostic night hour check (02:00-05:59)
        $driver = \Illuminate\Support\Facades\DB::connection()->getDriverName();
        $hourExpr = match ($driver) {
            'sqlite' => "CAST(strftime('%H', created_at) AS INTEGER)",
            'pgsql'  => 'CAST(EXTRACT(HOUR FROM created_at) AS INTEGER)',
            default  => 'HOUR(created_at)',
        };
        $nightClicks = (int) (clone $baseQuery)
            ->whereRaw("{$hourExpr} IN (2, 3, 4, 5)")
            ->count();
        $nightRatio = $nightClicks / $total;
        $timeScore = match (true) {
            $nightRatio > 0.3 => 10,
            $nightRatio > 0.15 => 5,
            default => 0,
        };
        $metrics['time_distribution'] = [
            'night_ratio' => round($nightRatio * 100, 1),
            'night_count' => $nightClicks,
            'score' => $timeScore,
            'max' => 10,
        ];

        // 6. Device Diversity (5%)
        $deviceScore = ($deviceTypes === 1 && $total > 50) ? 5 : 0;
        $metrics['device_diversity'] = [
            'unique_devices' => $deviceTypes,
            'score' => $deviceScore,
            'max' => 5,
        ];

        // Total score
        $totalScore = (int) round($botScore + $ipScore + $countryScore + $referrerScore + $timeScore + $deviceScore);

        if ($totalScore > 60 && empty($flagReasons)) {
            $flagReasons[] = "Fraud score at critical level: $totalScore";
        }

        // Auto-flag: Too many clicks in 24 hours
        $last24hClicks = (int) (clone $baseQuery)->where('created_at', '>', now()->subDay())->count();
        if ($last24hClicks > 10000) {
            $flagReasons[] = 'Abnormal traffic spike in last 24h: ' . number_format($last24hClicks);
        }

        return [
            'score' => $totalScore,
            'is_flagged' => !empty($flagReasons),
            'flag_reason' => !empty($flagReasons) ? implode('; ', $flagReasons) : null,
            'metrics' => $metrics,
            'summary' => [
                'total_clicks' => $total,
                'bot_clicks' => $botCount,
                'unique_ips' => $uniqueIps,
                'unique_countries' => $uniqueCountries,
            ],
        ];
    }
    
    /**
     * Get risk level
     */
    public function getRiskLevel(int $score): array
    {
        return match(true) {
            $score <= 20 => ['level' => 'low', 'label' => 'Low', 'color' => 'success'],
            $score <= 40 => ['level' => 'medium', 'label' => 'Medium', 'color' => 'warning'],
            $score <= 60 => ['level' => 'high', 'label' => 'High', 'color' => 'danger'],
            default => ['level' => 'critical', 'label' => 'Critical', 'color' => 'danger'],
        };
    }
}
