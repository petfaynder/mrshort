<?php

namespace App\Models;

use App\Services\FraudScoreService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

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
        'balance_refunded',
    ];

    protected $casts = [
        'is_flagged'       => 'boolean',
        'balance_refunded' => 'boolean',
        'amount'           => 'decimal:2',
        'payment_details'  => 'array',
    ];

    protected static function booted(): void
    {
        // Safety net: if status transitions to cancelled/rejected via Edit form, refund balance ONCE & release clicks
        static::updating(function (self $withdrawal) {
            if ($withdrawal->isDirty('status')) {
                $oldStatus = $withdrawal->getOriginal('status');
                $newStatus = $withdrawal->status;
                if (
                    in_array($oldStatus, ['pending', 'approved'], true)
                    && in_array($newStatus, ['cancelled', 'rejected'], true)
                    && !$withdrawal->balance_refunded
                ) {
                    $origUserId = $withdrawal->getOriginal('user_id') ?: $withdrawal->user_id;
                    $origAmount = (float) ($withdrawal->getOriginal('amount') ?? $withdrawal->amount);
                    $targetUser = $origUserId ? User::find($origUserId) : $withdrawal->user;
                    $targetUser?->refundEarnings($origAmount);
                    $withdrawal->balance_refunded = true;
                    LinkClick::where('withdrawal_id', $withdrawal->id)->update(['withdrawal_id' => null]);
                }
            }
        });

        // Safety net: if a pending/approved withdrawal is deleted before completion, refund balance ONCE & release clicks
        static::deleting(function (self $withdrawal) {
            if (
                in_array($withdrawal->getOriginal('status') ?: $withdrawal->status, ['pending', 'approved'], true)
                && !$withdrawal->balance_refunded
            ) {
                $origUserId = $withdrawal->getOriginal('user_id') ?: $withdrawal->user_id;
                $origAmount = (float) ($withdrawal->getOriginal('amount') ?? $withdrawal->amount);
                $targetUser = $origUserId ? User::find($origUserId) : $withdrawal->user;
                $targetUser?->refundEarnings($origAmount);
                $withdrawal->balance_refunded = true;
            }
            LinkClick::where('withdrawal_id', $withdrawal->id)->update(['withdrawal_id' => null]);
        });

        static::saved(function (self $withdrawal) {
            \Illuminate\Support\Facades\Cache::forget('seo_payment_proof_ledger_v1');
            if ($withdrawal->wasChanged('status') && in_array($withdrawal->status, ['completed', 'paid'], true)) {
                \App\Services\Seo\SeoSitemapService::forgetCaches();
            }
        });

        static::deleted(function () {
            \Illuminate\Support\Facades\Cache::forget('seo_payment_proof_ledger_v1');
        });
    }

    /**
     * Attach all unassigned paid clicks belonging to this user to this withdrawal for fraud scoring & audit.
     */
    public function attachUnassignedUserClicks(): int
    {
        if (!$this->user_id || !$this->id) {
            return 0;
        }

        return LinkClick::whereNull('withdrawal_id')
            ->where('is_skipped', false)
            ->where('cpm_rate', '>', 0)
            ->where(function ($q) {
                $q->where('user_id', $this->user_id)
                    ->orWhereHas('link', fn ($lq) => $lq->where('user_id', $this->user_id));
            })
            ->update(['withdrawal_id' => $this->id]);
    }

    /**
     * Atomically cancel or reject this withdrawal, refunding user balance exactly once under row lock.
     */
    public function cancelOrRejectWithRefund(string $newStatus = 'cancelled'): bool
    {
        return (bool) DB::transaction(function () use ($newStatus) {
            $locked = static::where('id', $this->id)->lockForUpdate()->first();
            if (!$locked || !in_array($locked->status, ['pending', 'approved'], true)) {
                return false;
            }

            if (!$locked->balance_refunded) {
                $locked->user?->refundEarnings((float) $locked->amount);
                $locked->balance_refunded = true;
            }

            $locked->status = $newStatus;
            $locked->saveQuietly();

            LinkClick::where('withdrawal_id', $locked->id)->update(['withdrawal_id' => null]);

            $this->refresh();
            return true;
        });
    }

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
                SUM(CASE WHEN is_bot = true THEN 1 ELSE 0 END) as bot_clicks,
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
