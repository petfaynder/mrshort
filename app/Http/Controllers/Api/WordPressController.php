<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\CpmRate;
use App\Models\Link;
use App\Models\LinkClick;
use App\Models\ReferralTransaction;
use App\Models\User;
use App\Models\UserVipHistory;
use App\Services\GeoIPService;
use App\Services\TelegramBonusService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Jenssegers\Agent\Agent;

class WordPressController extends Controller
{
    protected function hasValidApiToken(Request $request): bool
    {
        $token = $request->header('X-WP-Token');
        $validToken = setting('wordpress_api_token');

        if (!is_string($token) || trim($token) === '' || !is_string($validToken) || trim($validToken) === '') {
            return false;
        }

        return hash_equals(trim($validToken), trim($token));
    }

    /**
     * Get link data for WordPress plugin.
     * GET /api/wp/link/{code}
     */
    public function getLink(Request $request, string $code)
    {
        if (!$this->hasValidApiToken($request)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid API token',
            ], 401);
        }

        $link = Link::where('code', $code)->first();

        if (!$link) {
            return response()->json([
                'success' => false,
                'message' => 'Link not found',
            ], 404);
        }

        if ($link->is_blocked) {
            return response()->json([
                'success' => false,
                'message' => 'Link is blocked',
            ], 403);
        }

        if ($link->expires_at && Carbon::now()->isAfter($link->expires_at)) {
            return response()->json([
                'success' => false,
                'message' => 'Link has expired',
            ], 410);
        }

        $pagesCount = (int) setting('wordpress_pages_count', 2);
        $waitTime = (int) setting('wordpress_wait_time', 5);

        return response()->json([
            'success' => true,
            'link' => [
                'code' => $link->code,
                'original_url' => $link->original_url,
                'title' => $link->title,
            ],
            'settings' => [
                'pages_count' => $pagesCount,
                'wait_time' => $waitTime,
            ],
            'redirect_to' => url('/' . $link->code . '?wp_done=1'),
        ]);
    }

    /**
     * Record click from WordPress after interstitial pages complete.
     * POST /api/wp/click
     */
    public function recordClick(Request $request)
    {
        if (!$this->hasValidApiToken($request)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid API token',
            ], 401);
        }

        if (!$request->filled('code') && $request->filled('link_code')) {
            $request->merge(['code' => $request->input('link_code')]);
        }
        if (!$request->filled('ip') && $request->filled('visitor_ip')) {
            $request->merge(['ip' => $request->input('visitor_ip')]);
        }

        $validated = $request->validate([
            'code' => 'required|string|max:64',
            'ip' => 'nullable|ip',
            'country' => 'nullable|string|max:10',
            'pages_viewed' => 'nullable|integer|min:0|max:20',
            'user_agent' => 'nullable|string|max:512',
            'referrer' => 'nullable|string|max:512',
        ]);

        $link = Link::where('code', $validated['code'])->first();

        if (!$link) {
            return response()->json([
                'success' => false,
                'message' => 'Link not found',
            ], 404);
        }

        if ($link->is_blocked) {
            return response()->json([
                'success' => false,
                'message' => 'Link is blocked',
            ], 403);
        }

        if ($link->expires_at && Carbon::now()->isAfter($link->expires_at)) {
            return response()->json([
                'success' => false,
                'message' => 'Link has expired',
            ], 410);
        }

        $clientIp = (string) ($validated['ip'] ?? $request->ip() ?: '127.0.0.1');
        $countryIsoCode = !empty($validated['country'])
            ? strtoupper(substr(trim((string) $validated['country']), 0, 2))
            : null;
        $countryId = null;
        $isTor = false;

        if (!$countryIsoCode || strlen($countryIsoCode) !== 2) {
            $geo = app(GeoIPService::class)->getCountryInfo($clientIp, $request);
            $countryIsoCode = $geo['country_code'] ?? null;
            $countryId = $geo['country_id'] ?? null;
            $isTor = (bool) ($geo['is_tor'] ?? false);
        }

        $cpmRate = 0.0;
        if ($countryIsoCode) {
            $countryModel = Country::with('cpmTier')->where('iso_code', $countryIsoCode)->first();
            if ($countryModel) {
                $countryId = $countryModel->id;
                $countryCpmRate = CpmRate::where('country_id', $countryModel->id)->first();
                if ($countryCpmRate && (float) $countryCpmRate->publisher_rate > 0) {
                    $cpmRate = (float) $countryCpmRate->publisher_rate;
                } elseif ($countryModel->cpmTier && (float) $countryModel->cpmTier->publisher_cpm_rate > 0) {
                    $cpmRate = (float) $countryModel->cpmTier->publisher_cpm_rate;
                }
            }
        }

        if ($cpmRate <= 0.0) {
            $cpmRate = max(0.0, (float) setting('default_cpm_rate', 1.50));
        }

        $agent = new Agent();
        $uaString = (string) ($validated['user_agent'] ?? $request->userAgent() ?? '');
        if ($uaString !== '') {
            $agent->setUserAgent($uaString);
        }

        if ($agent->isDesktop()) {
            $deviceType = 'Desktop';
        } elseif ($agent->isTablet()) {
            $deviceType = 'Tablet';
        } elseif ($agent->isMobile()) {
            $deviceType = 'Mobile';
        } else {
            $deviceType = 'Other';
        }

        $os = $agent->platform() ?: 'Other';
        $browser = $agent->browser() ?: 'Other';
        $isBot = (bool) ($agent->isRobot() || $isTor);

        $rawReferer = trim((string) ($validated['referrer'] ?? $request->header('referer', '')));
        $resolvedReferrer = $rawReferer !== ''
            ? Str::limit($rawReferer, 250, '')
            : 'WordPress Redirect';

        $shouldPay = !$isBot;

        if (array_key_exists('pages_viewed', $validated) && $validated['pages_viewed'] !== null) {
            $requiredPages = max(1, (int) setting('wordpress_pages_count', 1));
            if ((int) $validated['pages_viewed'] < 1 || ((int) $validated['pages_viewed'] < $requiredPages && $requiredPages > 1 && (int) $validated['pages_viewed'] === 0)) {
                $shouldPay = false;
            }
        }

        $blockedReferrers = array_filter(array_map('trim', explode(',', (string) setting('block_referrer_domains', ''))));
        if ($rawReferer !== '' && !empty($blockedReferrers)) {
            $referrerHost = parse_url($rawReferer, PHP_URL_HOST);
            foreach ($blockedReferrers as $blocked) {
                if ($referrerHost && stripos($referrerHost, $blocked) !== false) {
                    $shouldPay = false;
                    break;
                }
            }
        }

        $appTz = config('app.timezone') ?: 'UTC';
        $dayStart = Carbon::now($appTz)->startOfDay()->utc();
        $dayEnd = Carbon::now($appTz)->endOfDay()->utc();
        $paidViewsPerDay = max(1, (int) setting('paid_views_per_day', 1));

        $recentClickCount = LinkClick::where('link_id', $link->id)
            ->where('ip_address', $clientIp)
            ->whereBetween('created_at', [$dayStart, $dayEnd])
            ->count() + 1;

        if ($shouldPay && $cpmRate > 0) {
            $checkIpLimit = function () use ($clientIp, $paidViewsPerDay, $dayStart, $dayEnd): bool {
                $paidToday = LinkClick::where('ip_address', $clientIp)
                    ->where('cpm_rate', '>', 0)
                    ->where('is_skipped', false)
                    ->whereBetween('created_at', [$dayStart, $dayEnd])
                    ->count();

                return $paidToday < $paidViewsPerDay;
            };

            try {
                $lock = Cache::lock('paid_click_ip:' . md5($clientIp), 5);
                $withinCap = $lock->block(2, $checkIpLimit);
            } catch (\Throwable) {
                $withinCap = $checkIpLimit();
            }

            if (!$withinCap) {
                $shouldPay = false;
            }
        }

        $isSkipped = false;
        if ($shouldPay && (bool) setting('click_reduction_enabled', false) && !empty($link->user_id)) {
            $userId = (int) $link->user_id;
            $guaranteeCount = max(0, (int) setting('click_guarantee_count', 5));

            $guaranteeMet = $guaranteeCount === 0 || Cache::remember("click_guarantee_met:{$userId}", 3600, function () use ($userId, $guaranteeCount) {
                $cnt = LinkClick::where('user_id', $userId)
                    ->where('cpm_rate', '>', 0)
                    ->where('is_skipped', false)
                    ->limit($guaranteeCount)
                    ->count();

                return $cnt >= $guaranteeCount;
            });

            if (!$guaranteeMet) {
                Cache::forget("click_guarantee_met:{$userId}");
            } else {
                $ratio = max(0.0, min(1.0, ((float) setting('click_record_ratio', 100)) / 100));
                $isSkipped = (mt_rand(1, 10000) / 10000) > $ratio;
            }
        }

        $recordCpmRate = ($isSkipped || !$shouldPay) ? 0.0 : $cpmRate;
        $recordShouldPay = !$isSkipped && $shouldPay && $recordCpmRate > 0;

        $linkClick = $link->clicks()->create([
            'user_id' => $link->user_id,
            'ip_address' => $clientIp,
            'country_id' => $countryId,
            'cpm_rate' => $recordCpmRate,
            'country' => $countryIsoCode,
            'city' => null,
            'referrer' => $resolvedReferrer,
            'device_type' => $deviceType,
            'os' => $os,
            'browser' => $browser,
            'is_bot' => $isBot,
            'recent_click_count' => $recentClickCount,
            'is_skipped' => $isSkipped,
        ]);

        $link->increment('clicks');

        $creditedEarning = 0.0;
        if (!empty($link->user_id) && $recordShouldPay) {
            $user = User::with('vipLevel')->find($link->user_id);
            if ($user && !in_array($user->status, ['banned', 'deactivated'], true)) {
                $baseEarning = $recordCpmRate / 1000;
                $bonusAmount = 0.0;

                if ($user->vipLevel && (float) $user->vipLevel->cpm_bonus_percent > 0) {
                    $bonusAmount += $baseEarning * ((float) $user->vipLevel->cpm_bonus_percent / 100);
                }

                $boosterPercent = $user->getActiveBoosterPercent('cpm_booster');
                if ($boosterPercent > 0) {
                    $bonusAmount += $baseEarning * ($boosterPercent / 100);
                }

                if ($user->hasTelegramBonus()) {
                    $telegramBonusService = app(TelegramBonusService::class);
                    $bonusAmount += $baseEarning * ($telegramBonusService->getCpmBonusMultiplier() - 1);
                }

                $earning = $baseEarning + $bonusAmount;
                $creditedEarning = $earning;

                if ($bonusAmount > 0) {
                    $linkClick->update(['bonus_amount' => $bonusAmount]);
                }

                User::where('id', $user->id)->increment('link_earnings', $earning);
                User::where('id', $user->id)->increment('monthly_earnings', $earning);

                try {
                    UserVipHistory::getCurrentMonth($user->id)->addEarnings((float) $earning);
                } catch (\Throwable $e) {
                    Log::debug('UserVipHistory update skipped on WP click: ' . $e->getMessage());
                }

                if (
                    $user->referred_by_user_id
                    && (int) $user->referred_by_user_id !== (int) $user->id
                    && setting('enable_referrals', true)
                ) {
                    $referralRatePercent = (float) setting('referral_commission_rate', 15);
                    if ($referralRatePercent > 0) {
                        $referrerUser = User::find($user->referred_by_user_id);
                        if ($referrerUser && !in_array($referrerUser->status, ['banned', 'deactivated'], true)) {
                            $commissionDecimal = $referralRatePercent / 100;
                            $commissionAmount = $earning * $commissionDecimal;
                            if ($commissionAmount > 0) {
                                User::where('id', $referrerUser->id)->increment('referral_earnings', $commissionAmount);
                                ReferralTransaction::create([
                                    'referrer_id' => $referrerUser->id,
                                    'referred_user_id' => $user->id,
                                    'link_click_id' => $linkClick->id,
                                    'base_click_earning' => $earning,
                                    'amount' => $commissionAmount,
                                    'commission_rate' => $commissionDecimal,
                                ]);
                            }
                        }
                    }
                }
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Click recorded',
            'click_id' => $linkClick->id,
            'paid' => $recordShouldPay,
            'counted' => $recordShouldPay,
            'cpm_rate' => round($recordCpmRate, 4),
            'earning' => round($creditedEarning, 6),
            'original_url' => $link->original_url,
        ]);
    }

    /**
     * Test connection from WordPress plugin.
     * GET /api/wp/test
     */
    public function testConnection(Request $request)
    {
        if (!$this->hasValidApiToken($request)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid API token',
            ], 401);
        }

        return response()->json([
            'success' => true,
            'message' => 'Connection successful',
            'settings' => [
                'pages_count' => (int) setting('wordpress_pages_count', 2),
                'wait_time' => (int) setting('wordpress_wait_time', 5),
            ],
        ]);
    }
}
