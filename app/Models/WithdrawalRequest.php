<?php

namespace App\Models;

use App\Services\FraudScoreService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WithdrawalRequest extends Model
{
    protected $fillable = [
        'user_id',
        'amount',
        'payment_method',
        'payment_details',
        'status',
        'fraud_score',
        'is_flagged',
        'flag_reason',
    ];

    protected $casts = [
        'is_flagged'      => 'boolean',
        'amount'          => 'decimal:2',
        'payment_details' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function clicks(): HasMany
    {
        return $this->hasMany(LinkClick::class, 'withdrawal_id');
    }

    public function calculateAndSaveFraudScore(): array
    {
        $service = app(FraudScoreService::class);
        $result = $service->calculate($this);

        $this->fraud_score = $result['score'];
        $this->is_flagged = $result['is_flagged'];
        $this->flag_reason = $result['flag_reason'];
        $this->save();

        return $result;
    }

    public function getRiskLevel(): array
    {
        return app(FraudScoreService::class)->getRiskLevel($this->fraud_score ?? 0);
    }

    /**
     * O(1) SQL aggregate traffic statistics (never loads all click rows into PHP memory).
     */
    public function getTrafficStats(): array
    {
        $agg = $this->clicks()
            ->selectRaw('
                COUNT(*) as total_clicks,
                SUM(CASE WHEN is_bot = 1 THEN 1 ELSE 0 END) as bot_clicks,
                COUNT(DISTINCT ip_address) as unique_ips,
                COUNT(DISTINCT country_id) as unique_countries
            ')
            ->first();

        $total = (int) ($agg->total_clicks ?? 0);

        if ($total === 0) {
            return [
                'total_clicks' => 0,
                'bot_clicks' => 0,
                'bot_percentage' => 0,
                'unique_ips' => 0,
                'unique_countries' => 0,
                'top_devices' => [],
                'top_browsers' => [],
                'top_os' => [],
                'top_countries' => [],
                'top_referrers' => [],
            ];
        }

        $botClicks = (int) ($agg->bot_clicks ?? 0);

        $groupDimension = function (string $column, int $limit) use ($total): array {
            return $this->clicks()
                ->selectRaw("{$column} as dim_key, COUNT(*) as cnt")
                ->groupBy('dim_key')
                ->orderByDesc('cnt')
                ->limit($limit)
                ->get()
                ->mapWithKeys(fn ($row) => [
                    (string) ($row->dim_key ?: 'Bilinmiyor') => [
                        'count' => (int) $row->cnt,
                        'percentage' => round(((int) $row->cnt) / $total * 100, 1),
                    ],
                ])
                ->toArray();
        };

        return [
            'total_clicks' => $total,
            'bot_clicks' => $botClicks,
            'bot_percentage' => round($botClicks / $total * 100, 1),
            'unique_ips' => (int) ($agg->unique_ips ?? 0),
            'unique_countries' => (int) ($agg->unique_countries ?? 0),
            'top_devices' => $groupDimension('device_type', 5),
            'top_browsers' => $groupDimension('browser', 6),
            'top_os' => $groupDimension('os', 6),
            'top_countries' => $groupDimension('country', 10),
            'top_referrers' => $groupDimension('referrer', 10),
        ];
    }
}
