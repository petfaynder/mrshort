<?php

namespace App\Services;

use App\Models\CpmCampaign;
use App\Models\CpmRate;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class CpmCampaignService
{
    /**
     * Start a new CPM campaign
     *
     * @param string $name
     * @param float $multiplier
     * @param Carbon $startDate
     * @param Carbon $endDate
     * @return CpmCampaign
     * @throws \Exception
     */
    public function startCampaign(string $name, float $multiplier, Carbon $startDate, Carbon $endDate): CpmCampaign
    {
        // Check for expired campaigns first and clear them
        $this->checkExpiredCampaigns();

        $safeMultiplier = (float) $multiplier;
        if ($safeMultiplier <= 0) {
            throw new \Exception('Multiplier must be greater than zero.');
        }

        // Check if there's already an active campaign
        $activeCampaign = CpmCampaign::active()->first();
        if ($activeCampaign) {
            throw new \Exception('There is already an active or scheduled campaign. Please stop it before starting a new one.');
        }

        // Guard future start dates since campaign rates are applied immediately
        if ($startDate->gt(now()->addSeconds(5))) {
            throw new \Exception('Start date cannot be in the future because campaign rates are applied immediately.');
        }

        // Validate dates
        if ($endDate <= $startDate) {
            throw new \Exception('End date must be after start date.');
        }

        if ($endDate <= now()) {
            throw new \Exception('End date must be in the future.');
        }

        $campaign = DB::transaction(function () use ($name, $safeMultiplier, $startDate, $endDate) {
            // Backup all current CPM rates
            $allRates = CpmRate::all()->map(function ($rate) {
                return [
                    'id' => $rate->id,
                    'country_id' => $rate->country_id,
                    'publisher_rate' => $rate->publisher_rate,
                    'advertiser_rate' => $rate->advertiser_rate,
                ];
            })->toArray();

            // Create campaign record
            $campaign = CpmCampaign::create([
                'name' => $name,
                'multiplier' => $safeMultiplier,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'status' => 'active',
                'original_rates_backup' => $allRates,
            ]);

            // Apply multiplier to publisher rates only (advertiser rates stay the same)
            CpmRate::query()->update([
                'publisher_rate' => DB::raw('publisher_rate * ' . $safeMultiplier),
            ]);

            Log::info("CPM Campaign '{$name}' started with multiplier {$safeMultiplier}x", [
                'campaign_id' => $campaign->id,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'rates_count' => count($allRates),
            ]);

            return $campaign;
        });

        $this->clearCpmCaches();

        return $campaign;
    }

    /**
     * Stop an active campaign and revert rates
     *
     * @param int|null $campaignId If null, stops the currently active campaign
     * @return bool
     * @throws \Exception
     */
    public function stopCampaign(?int $campaignId = null): bool
    {
        $campaign = $campaignId
            ? CpmCampaign::findOrFail($campaignId)
            : CpmCampaign::active()->first();

        if (!$campaign) {
            throw new \Exception('No active campaign found to stop.');
        }

        if ($campaign->status !== 'active') {
            throw new \Exception('Campaign is not active and cannot be stopped.');
        }

        $result = DB::transaction(function () use ($campaign) {
            // Restore original rates from backup
            $this->restoreRatesFromBackup($campaign->original_rates_backup ?? []);

            // Mark campaign as cancelled
            $campaign->markAsCancelled();

            Log::info("CPM Campaign '{$campaign->name}' stopped manually", [
                'campaign_id' => $campaign->id,
            ]);

            return true;
        });

        $this->clearCpmCaches();

        return $result;
    }

    /**
     * Check for expired campaigns and auto-revert them
     *
     * @return int Number of campaigns expired
     */
    public function checkExpiredCampaigns(): int
    {
        $expiredCampaigns = CpmCampaign::active()
            ->where('end_date', '<=', now())
            ->get();

        $count = 0;

        foreach ($expiredCampaigns as $campaign) {
            DB::transaction(function () use ($campaign) {
                // Restore original rates
                $this->restoreRatesFromBackup($campaign->original_rates_backup ?? []);

                // Mark as expired
                $campaign->markAsExpired();

                Log::info("CPM Campaign '{$campaign->name}' expired and rates reverted", [
                    'campaign_id' => $campaign->id,
                    'end_date' => $campaign->end_date,
                ]);
            });

            $count++;
        }

        if ($count > 0) {
            $this->clearCpmCaches();
        }

        return $count;
    }

    /**
     * Get the currently active campaign, if any
     *
     * @return CpmCampaign|null
     */
    public function getActiveCampaign(): ?CpmCampaign
    {
        $this->checkExpiredCampaigns();

        return CpmCampaign::active()->first();
    }

    /**
     * Restore CPM rates from backup
     *
     * @param array $backup
     * @return void
     */
    protected function restoreRatesFromBackup(array $backup): void
    {
        foreach ($backup as $rateData) {
            // Only restore publisher rates (advertiser rates were never changed)
            CpmRate::where('id', $rateData['id'])->update([
                'publisher_rate' => $rateData['publisher_rate'],
            ]);
        }

        Log::debug('CPM rates restored from backup', [
            'rates_count' => count($backup),
        ]);
    }

    /**
     * Clear cached payout & country CPM rates
     */
    protected function clearCpmCaches(): void
    {
        Cache::forget('public_payout_rates_v1');
        Cache::forget('public_payout_rates_v2');
        Cache::forget('welcome_top_cpm_rates_v1');
        Cache::forget('seo_live_country_cpm_rates');
        Cache::forget('seo_live_advertiser_cpm_rates');
        Cache::forget('admin_country_adv_rates_map');
        Cache::forget('seo_llms_txt_v1');
        \App\Services\Seo\SeoSitemapService::forgetCaches();
        Cache::forget('cpm_rates');
        Cache::forget('cpm_rates_all');
        Cache::forget('default_cpm_rates');

        $countryIds = CpmRate::pluck('country_id')->filter()->unique();
        foreach ($countryIds as $countryId) {
            Cache::forget("cpm_rate_country_{$countryId}");
            Cache::forget("cpm_rate_{$countryId}");
        }

        if (Schema::hasTable('countries')) {
            $isoCol = Schema::hasColumn('countries', 'iso_code')
                ? 'iso_code'
                : (Schema::hasColumn('countries', 'code') ? 'code' : null);

            if ($isoCol) {
                $codes = DB::table('countries')->pluck($isoCol)->filter();
                foreach ($codes as $code) {
                    $upper = strtoupper((string) $code);
                    $lower = strtolower((string) $code);
                    Cache::forget("cpm_rate_{$upper}");
                    Cache::forget("cpm_rate_{$lower}");
                    Cache::forget("cpm_rate_iso_{$upper}");
                    Cache::forget("country_cpm_{$upper}");
                    Cache::forget("geo_country_cpm:{$upper}");
                    Cache::forget("geo_country_cpm:{$lower}");
                }
            }
        }
    }
}
