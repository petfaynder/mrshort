<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class AdCampaign extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'campaign_type',
        'is_active',
        'approval_status',
        'rejection_reason',
        'approved_at',
        'payment_status',
        'payment_provider',
        'external_payment_id',
        'targeting_rules',
        'total_impressions',
        'total_clicks',
        'daily_clicks',
        'daily_clicks_date',
        'campaign_template_id',
        'start_date',
        'end_date',
        'daily_click_limit',
        'daily_budget',
        'bidding_strategy',
        'frequency_cap',
        'frequency_cap_unit',
        'estimated_traffic',
        'available_traffic',
        'budget',
        'run_until_budget_depleted',
        'campaign_schedule',
        'is_telegram_promotion',
    ];

    protected $casts = [
        'targeting_rules' => 'json',
        'is_active' => 'boolean',
        'campaign_type' => \App\Enums\CampaignType::class,
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'approved_at' => 'datetime',
        'daily_clicks_date' => 'date',
        'daily_clicks' => 'integer',
        'daily_click_limit' => 'integer',
        'daily_budget' => 'decimal:2',
        'frequency_cap' => 'integer',
        'frequency_cap_unit' => 'string',
        'estimated_traffic' => 'integer',
        'available_traffic' => 'integer',
        'budget' => 'decimal:2',
        'run_until_budget_depleted' => 'boolean',
        'campaign_schedule' => 'json',
        'is_telegram_promotion' => 'boolean',
    ];

    /**
     * Desired clicks target configured on the campaign (0 = unlimited).
     */
    public function getDesiredClicksAttribute(): int
    {
        $rules = is_array($this->targeting_rules) ? $this->targeting_rules : [];
        return (int) ($rules['desired_clicks'] ?? 0);
    }

    /**
     * Target popup URL configured on the campaign.
     */
    public function getPopupUrlAttribute(): ?string
    {
        $rules = is_array($this->targeting_rules) ? $this->targeting_rules : [];
        return $rules['popup_url'] ?? $rules['url'] ?? null;
    }

    /**
     * Determine whether this campaign has exhausted its purchased clicks or end date.
     */
    public function isDepleted(): bool
    {
        $desired = $this->desired_clicks;
        if ($desired > 0 && (int) $this->total_clicks >= $desired) {
            return true;
        }

        if (!$this->run_until_budget_depleted && $this->end_date && Carbon::now()->endOfDay()->gt($this->end_date->copy()->endOfDay()) && Carbon::now()->gt($this->end_date->copy()->endOfDay())) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether this campaign is currently eligible to serve impressions.
     */
    public function canServeNow(?Carbon $now = null): bool
    {
        $now = $now ?: Carbon::now();

        if (!$this->is_active) {
            return false;
        }

        if (($this->approval_status ?? 'pending') !== 'approved') {
            return false;
        }

        if (($this->payment_status ?? 'unpaid') !== 'paid') {
            return false;
        }

        if ($this->start_date && $now->lt($this->start_date->copy()->startOfDay())) {
            return false;
        }

        if (!$this->run_until_budget_depleted && $this->end_date && $now->gt($this->end_date->copy()->endOfDay())) {
            return false;
        }

        if ($this->desired_clicks > 0 && (int) $this->total_clicks >= $this->desired_clicks) {
            return false;
        }

        if ($this->daily_click_limit && $this->daily_click_limit > 0) {
            $today = $now->toDateString();
            $todayClicks = ($this->daily_clicks_date && $this->daily_clicks_date->toDateString() === $today)
                ? (int) $this->daily_clicks
                : 0;
            if ($todayClicks >= (int) $this->daily_click_limit) {
                return false;
            }
        }

        return true;
    }

    protected static function booted(): void
    {
        static::updating(function (self $campaign) {
            if (
                $campaign->isDirty('approval_status')
                && $campaign->approval_status === 'rejected'
                && $campaign->payment_status === 'paid'
            ) {
                $campaign->is_active = false;
                $rules = is_array($campaign->targeting_rules) ? $campaign->targeting_rules : [];
                if (empty($rules['refunded_at'])) {
                    $refund = $campaign->calculateProratedRefundAmount();
                    if ($refund > 0) {
                        $campaign->user?->refundEarnings($refund);
                    }
                    $rules['refunded_at'] = now()->toIso8601String();
                    $rules['refunded_amount'] = $refund;
                    $campaign->targeting_rules = $rules;
                }
            }
        });

        static::deleting(function (self $campaign) {
            if ($campaign->payment_status === 'paid') {
                $rules = is_array($campaign->targeting_rules) ? $campaign->targeting_rules : [];
                if (empty($rules['refunded_at'])) {
                    $refund = $campaign->calculateProratedRefundAmount();
                    if ($refund > 0) {
                        $campaign->user?->refundEarnings($refund);
                    }
                }
            }
        });
    }

    public function getCtrAttribute(): float
    {
        $impressions = (int) ($this->total_impressions ?? 0);
        if ($impressions <= 0) {
            return 0.0;
        }

        return round(((int) ($this->total_clicks ?? 0) / $impressions) * 100, 2);
    }

    public function calculateProratedRefundAmount(): float
    {
        if ($this->payment_status !== 'paid') {
            return 0.0;
        }

        $rules = is_array($this->targeting_rules) ? $this->targeting_rules : [];
        if (!empty($rules['refunded_at'])) {
            return 0.0;
        }

        $paidTotal = (float) ($rules['paid_amount'] ?? $this->budget ?? 0);
        if ($paidTotal <= 0) {
            return 0.0;
        }

        $desired = max(0, $this->desired_clicks);
        $delivered = max(0, (int) ($this->total_clicks ?? 0));

        if ($desired > 0) {
            if ($delivered >= $desired) {
                return 0.0;
            }
            return round(max(0.0, $paidTotal * (1 - ($delivered / $desired))), 4);
        }

        return $delivered === 0 ? round($paidTotal, 4) : 0.0;
    }

    /**
     * Atomically refund unused campaign balance once under a row lock.
     */
    public function refundUnusedBalance(?string $reason = null): float
    {
        return (float) \Illuminate\Support\Facades\DB::transaction(function () use ($reason) {
            $locked = static::where('id', $this->id)->lockForUpdate()->first();
            if (!$locked || $locked->payment_status !== 'paid') {
                return 0.0;
            }

            $rules = is_array($locked->targeting_rules) ? $locked->targeting_rules : [];
            if (!empty($rules['refunded_at'])) {
                return 0.0;
            }

            $refundAmount = $locked->calculateProratedRefundAmount();
            if ($refundAmount > 0) {
                $locked->user?->refundEarnings($refundAmount);
            }

            $rules['refunded_at'] = now()->toIso8601String();
            $rules['refunded_amount'] = $refundAmount;
            if ($reason) {
                $rules['refund_reason'] = $reason;
            }

            $locked->targeting_rules = $rules;
            $locked->is_active = false;
            $locked->saveQuietly();

            $this->refresh();
            return $refundAmount;
        });
    }

    /**
     * Atomically record a click under row lock and auto-pause campaign if desired_clicks is reached.
     */
    public function recordClick(): void
    {
        \Illuminate\Support\Facades\DB::transaction(function () {
            $locked = static::where('id', $this->id)->lockForUpdate()->first();
            if (!$locked) {
                return;
            }

            $today = Carbon::now()->toDateString();
            $isSameDay = $locked->daily_clicks_date && $locked->daily_clicks_date->toDateString() === $today;

            $newTotalClicks = ((int) $locked->total_clicks) + 1;
            $newDailyClicks = $isSameDay ? (((int) $locked->daily_clicks) + 1) : 1;

            $updates = [
                'total_clicks' => $newTotalClicks,
                'daily_clicks' => $newDailyClicks,
                'daily_clicks_date' => $today,
            ];

            if ($locked->desired_clicks > 0 && $newTotalClicks >= $locked->desired_clicks) {
                $updates['is_active'] = false;
            }

            $locked->update($updates);
            $this->refresh();
        });
    }

    /**
     * Kampanyayı oluşturan kullanıcıyı getirir.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Kampanyanın türetildiği şablonu getirir.
     */
    public function campaignTemplate(): BelongsTo
    {
        return $this->belongsTo(CampaignTemplate::class);
    }
}
