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

    /**
     * Record a click and auto-pause campaign if desired_clicks is reached.
     */
    public function recordClick(): void
    {
        $today = Carbon::now()->toDateString();
        $isSameDay = $this->daily_clicks_date && $this->daily_clicks_date->toDateString() === $today;

        $newTotalClicks = ((int) $this->total_clicks) + 1;
        $newDailyClicks = $isSameDay ? (((int) $this->daily_clicks) + 1) : 1;

        $updates = [
            'total_clicks' => $newTotalClicks,
            'daily_clicks' => $newDailyClicks,
            'daily_clicks_date' => $today,
        ];

        if ($this->desired_clicks > 0 && $newTotalClicks >= $this->desired_clicks) {
            $updates['is_active'] = false;
        }

        $this->update($updates);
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
