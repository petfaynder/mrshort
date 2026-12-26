<?php

namespace App\Http\Controllers;

use App\Models\Link;
use App\Models\AdSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\LinkClick;
use GeoIp2\Database\Reader;
use Illuminate\Support\Facades\Storage;
use Jenssegers\Agent\Agent;
use App\Models\AdCampaign; // Added
use App\Models\CampaignTemplate; // Added
use App\Models\CampaignTemplateStep; // Added
use App\Models\CampaignTemplateAd; // Added
use App\Enums\CampaignType;
use App\Enums\FrequencyCapUnit; // Add this import
use App\Services\VisitorDetectionService;
use Illuminate\Support\Facades\View;
use Carbon\Carbon;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Response;

class LinkController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'original_url' => 'required|url|max:2048',
        ]);

        // Enforce home shortener captcha if enabled in Site Settings
        $captchaService = app(\App\Services\CaptchaService::class);
        if ($captchaService->shouldShow('home_shortener')) {
            $token = $request->input($captchaService->getTokenFieldName());
            if (!$captchaService->verify($token, $this->getClientIp($request))) {
                return redirect('/')->withErrors(['captcha' => 'Please complete the security verification.'])->withInput();
            }
        }

        // Validate URL against banned words, disallowed domains
        $validator = app(\App\Services\LinkValidationService::class);
        $errors = $validator->validate($request->input('original_url'));

        if (!empty($errors)) {
            return redirect('/')->withErrors(['original_url' => $errors[0]]);
        }

        $safetyErrors = $validator->checkUrlSafety($request->input('original_url'));
        if (!empty($safetyErrors)) {
            return redirect('/')->withErrors(['original_url' => $safetyErrors[0]]);
        }

        $codeLength = max(4, min(12, (int) setting('link_code_length', 6)));

        // Retry loop to guarantee a unique code
        $attempts = 0;
        do {
            $code = Str::random($codeLength);
            $attempts++;
        } while (Link::where('code', $code)->exists() && $attempts < 15);

        $link = Link::create([
            'user_id'      => auth()->id(),
            'original_url' => $request->input('original_url'),
            'code'         => $code,
        ]);

        return redirect('/')->with('success', 'Link shortened: ' . $link->shortLink());
    }

    public function apiStore(Request $request)
    {
        $minAlias = max(3, (int) setting('alias_min_length', 4));
        $maxAlias = max($minAlias, (int) setting('alias_max_length', 20));

        $request->validate([
            'url' => 'required|url|max:2048',
            'alias' => "nullable|string|alpha_dash|min:{$minAlias}|max:{$maxAlias}",
        ]);

        // Enforce home shortener captcha ONLY on public guest web route (not Sanctum API)
        if ($request->routeIs('guest.shorten')) {
            $captchaService = app(\App\Services\CaptchaService::class);
            if ($captchaService->shouldShow('home_shortener')) {
                $token = $request->input($captchaService->getTokenFieldName());
                if (!$captchaService->verify($token, $this->getClientIp($request))) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Please complete the security verification before shortening.',
                    ], 422);
                }
            }
        }

        // Validate URL
        $validator = app(\App\Services\LinkValidationService::class);
        $errors = $validator->validate($request->input('url'));

        if (!empty($errors)) {
            return response()->json(['success' => false, 'message' => $errors[0]], 400);
        }

        $safetyErrors = $validator->checkUrlSafety($request->input('url'));
        if (!empty($safetyErrors)) {
            return response()->json(['success' => false, 'message' => $safetyErrors[0]], 400);
        }

        $customAlias = trim((string) $request->input('alias', ''));
        if ($customAlias !== '') {
            $reserved = array_merge(
                ['admin', 'api', 'auth', 'login', 'register', 'logout', 'dashboard', 'user', 'blog', 'feedback', 'page', 'stats', 'link', 'go', 'guest', 'dmca', 'payout-rates', 'cpm-calculator', 'alternatives', 'monetize', 'privacy-policy', 'terms-of-service', 'cookie-policy', 'api-documentation'],
                array_filter(array_map('trim', explode(',', strtolower((string) setting('reserved_aliases', '')))))
            );
            if (in_array(strtolower($customAlias), $reserved, true) || Link::where('code', $customAlias)->exists()) {
                return response()->json(['success' => false, 'message' => 'The requested alias is already taken or reserved.'], 422);
            }
            $code = $customAlias;
        } else {
            $codeLength = max(4, min(12, (int) setting('link_code_length', 6)));
            $attempts = 0;
            do {
                $code = Str::random($codeLength);
                $attempts++;
            } while (Link::where('code', $code)->exists() && $attempts < 15);
        }

        $link = Link::create([
            'user_id' => auth()->id(),
            'original_url' => $request->input('url'),
            'code' => $code,
        ]);

        return response()->json([
            'success' => true,
            'short_link' => $link->shortLink(),
            'code' => $link->code,
            'original_url' => $link->original_url,
        ]);
    }

    /**
     * Authenticated API: List publisher's shortened links (GET /api/links)
     */
    public function apiList(Request $request)
    {
        $perPage = min(100, max(1, (int) $request->query('per_page', 15)));
        $paginator = Link::where('user_id', $request->user()->id)
            ->latest()
            ->paginate($perPage);

        $data = collect($paginator->items())->map(fn (Link $link) => [
            'code' => $link->code,
            'short_link' => $link->shortLink(),
            'original_url' => $link->original_url,
            'title' => $link->title,
            'clicks' => (int) $link->clicks,
            'is_hidden' => (bool) $link->is_hidden,
            'expires_at' => $link->expires_at?->toIso8601String(),
            'created_at' => $link->created_at?->toIso8601String(),
        ]);

        return response()->json([
            'success' => true,
            'data' => $data,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    /**
     * Authenticated API: Get statistics for a specific publisher link (GET /api/stats/{code})
     */
    public function apiStats(Request $request, string $code)
    {
        $link = Link::where('code', $code)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$link) {
            return response()->json(['success' => false, 'message' => 'Link not found.'], 404);
        }

        $totalClicks = $link->clicks()->count();
        $paidClicks = $link->clicks()->where('is_skipped', false)->where('is_bot', false)->where('cpm_rate', '>', 0)->count();
        $uniqueClicks = $link->clicks()->distinct('ip_address')->count('ip_address');
        $earnings = (float) $link->clicks()
            ->where('is_skipped', false)
            ->selectRaw('COALESCE(SUM((cpm_rate / 1000) + COALESCE(bonus_amount, 0)), 0) as total')
            ->value('total');

        $countries = $link->clicks()
            ->whereNotNull('country')
            ->selectRaw('country, COUNT(*) as count')
            ->groupBy('country')
            ->orderByDesc('count')
            ->limit(10)
            ->pluck('count', 'country');

        $referrers = $link->clicks()
            ->whereNotNull('referrer')
            ->selectRaw('referrer, COUNT(*) as count')
            ->groupBy('referrer')
            ->orderByDesc('count')
            ->limit(10)
            ->pluck('count', 'referrer');

        return response()->json([
            'success' => true,
            'code' => $link->code,
            'short_link' => $link->shortLink(),
            'original_url' => $link->original_url,
            'total_clicks' => $totalClicks,
            'paid_clicks' => $paidClicks,
            'unique_clicks' => $uniqueClicks,
            'earnings' => round($earnings, 6),
            'countries' => $countries,
            'referrers' => $referrers,
            'created_at' => $link->created_at?->toIso8601String(),
        ]);
    }

    /**
     * Web Dashboard: Detailed stats view for a single link (/stats/{code})
     */
    public function showStats(Request $request, string $code)
    {
        $link = Link::where('code', $code)->firstOrFail();

        if (!auth()->check()) {
            return redirect()->route('login');
        }

        if ($link->user_id !== auth()->id() && !auth()->user()->is_admin) {
            abort(403);
        }

        $totalClicks = $link->clicks()->count();
        $paidClicks = $link->clicks()->where('is_skipped', false)->where('is_bot', false)->where('cpm_rate', '>', 0)->count();
        $uniqueIps = $link->clicks()->distinct('ip_address')->count('ip_address');
        $totalEarnings = (float) $link->clicks()
            ->where('is_skipped', false)
            ->selectRaw('COALESCE(SUM((cpm_rate / 1000) + COALESCE(bonus_amount, 0)), 0) as total')
            ->value('total');

        $topCountries = $link->clicks()
            ->selectRaw("COALESCE(NULLIF(country, ''), 'Unknown') as label, COUNT(*) as total")
            ->groupBy('label')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        $topReferrers = $link->clicks()
            ->selectRaw("COALESCE(NULLIF(referrer, ''), 'Direct Access') as label, COUNT(*) as total")
            ->groupBy('label')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        $topDevices = $link->clicks()
            ->selectRaw("COALESCE(NULLIF(device_type, ''), 'Desktop') as label, COUNT(*) as total")
            ->groupBy('label')
            ->orderByDesc('total')
            ->get();

        $dailyRaw = $link->clicks()
            ->where('created_at', '>=', now()->subDays(13)->startOfDay())
            ->selectRaw('DATE(created_at) as d, COUNT(*) as total')
            ->groupBy('d')
            ->pluck('total', 'd');

        $dailyLabels = [];
        $dailyValues = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = now()->subDays($i)->format('Y-m-d');
            $dailyLabels[] = now()->subDays($i)->format('M d');
            $dailyValues[] = (int) ($dailyRaw[$day] ?? 0);
        }

        return view('user.links.stats', compact(
            'link',
            'totalClicks',
            'paidClicks',
            'uniqueIps',
            'totalEarnings',
            'topCountries',
            'topReferrers',
            'topDevices',
            'dailyLabels',
            'dailyValues'
        ));
    }

    /**
     * Show captcha verification page for shortlink
     * Now redirects to main shortlink route which has captcha overlay in interstitial
     */
    public function showCaptcha(string $code)
    {
        $link = Link::where('code', $code)->first();
        
        if (!$link) {
            abort(404);
        }
        
        // Redirect to the main shortlink route - captcha overlay is in interstitial page
        return redirect()->route('shortlink.redirect', $code);
    }
    
    /**
     * Verify captcha and redirect to original link
     */
    public function verifyCaptcha(Request $request, string $code)
    {
        $link = Link::where('code', $code)->first();
        
        if (!$link) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Link not found'], 404);
            }
            abort(404);
        }
        
        // Sanitize redirect_to to prevent Open Redirect attacks
        $rawRedirect = (string) $request->input('redirect_to', '');
        $redirectTo = route('shortlink.redirect', $code);
        if ($rawRedirect !== '') {
            if (str_starts_with($rawRedirect, '/') && !str_starts_with($rawRedirect, '//')) {
                $redirectTo = $rawRedirect;
            } else {
                $parsedHost = parse_url($rawRedirect, PHP_URL_HOST);
                if ($parsedHost && strcasecmp($parsedHost, $request->getHost()) === 0) {
                    $redirectTo = $rawRedirect;
                }
            }
        }
        
        // Verify captcha (passes real visitor IP for Cloudflare Turnstile siteverify)
        $captchaService = app(\App\Services\CaptchaService::class);
        $tokenField = $captchaService->getTokenFieldName();
        $token = $request->input($tokenField);

        if (!$captchaService->verify($token, $this->getClientIp($request))) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Security verification failed. Please complete the challenge and try again.',
                ], 422);
            }
            return redirect($redirectTo)
                ->with('captcha_error', 'Security verification failed. Please try again.');
        }

        // Store verification in session
        session()->put('captcha_verified_' . $code, true);
        
        // Return JSON for AJAX or redirect for form
        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }
        
        return redirect($redirectTo);
    }

    /**
     * Handles short-link redirect: records the click and routes through ad steps.
     *
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse|\Illuminate\View\View
     */
    public function redirect(Request $request, Agent $agent, string $code)
    {
        $link = Link::where('code', $code)->first();

        if ($link) {
            // Check if link is blocked (DMCA or other violation)
            if ($link->is_blocked) {
                return response()->view('errors.blocked-link', ['code' => $code], 403);
            }

            // Check if link has expired
            if ($link->expires_at && Carbon::now()->isAfter($link->expires_at)) {
                return redirect('/')->with('error', 'This short link has expired.');
            }
            
            // Note: Captcha is now shown as overlay in ad page
            // No redirect needed here - the ad view handles captcha display
            
            $countryId = null;
            $countryIsoCode = null;
            $city = null;
            $cpmRate = 0.0000; // Initialize $cpmRate
            $deviceType = 'Unknown';
            $os = 'Unknown';
            $browser = 'Unknown';
            $isBot = false;
            $recentClickCount = 0; // Initialize $recentClickCount

            // Get GeoIP information
            $clientIp = $this->getClientIp($request);
            \Log::info('LinkController: Detected client IP address.', ['ip' => $clientIp]);


            $databasePath = storage_path('app/private/geoip/GeoLite2-Country.mmdb'); // Corrected path
            \Log::info('Checking GeoLite2-Country.mmdb.', ['path' => $databasePath]);

            if (file_exists($databasePath)) {
                try {
                    $reader = new Reader($databasePath);
                    $record = $reader->country($clientIp);
                    $countryIsoCode = $record->country->isoCode;

                    // Cached Country + Publisher CPM lookup (eliminates 2 DB queries per redirect)
                    $countryInfo = \Illuminate\Support\Facades\Cache::remember(
                        "geo_country_cpm:{$countryIsoCode}",
                        300,
                        function () use ($countryIsoCode) {
                            $countryModel = \App\Models\Country::where('iso_code', $countryIsoCode)->first();
                            if (!$countryModel) {
                                return null;
                            }
                            $countryCpmRate = \App\Models\CpmRate::where('country_id', $countryModel->id)->first();
                            return [
                                'id' => $countryModel->id,
                                'cpm' => ($countryCpmRate && $countryCpmRate->publisher_rate > 0)
                                    ? (float) $countryCpmRate->publisher_rate
                                    : 0.0,
                            ];
                        }
                    );

                    if ($countryInfo) {
                        $countryId = $countryInfo['id'];
                        if ($countryInfo['cpm'] > 0) {
                            $cpmRate = $countryInfo['cpm'];
                        }
                    }
                } catch (\Exception $e) {
                    \Log::debug('GeoIP lookup failed.', ['ip' => $clientIp, 'error' => $e->getMessage()]);
                }
            }

            // Determine device, OS, browser, and bot status using Jenssegers/Agent
            if ($agent->isDesktop()) {
                $deviceType = 'Desktop';
            } elseif ($agent->isTablet()) {
                $deviceType = 'Tablet';
            } elseif ($agent->isMobile()) {
                $deviceType = 'Mobile';
            } else {
                $deviceType = 'Other';
            }

            $os = $agent->platform();
            $browser = $agent->browser();
            $isBot = $agent->isRobot();

            // TODO: Implement logic to get recent click count for frequency capping.
            // For now, it's initialized to 0 and incremented by 1 in the create method.
            // This needs to be properly implemented based on user/link click history.
            // $recentClickCount = LinkClick::where('link_id', $link->id)
            //     ->where('ip_address', $clientIp)
            //     ->where('created_at', '>=', Carbon::now()->subHours(24)) // Example: last 24 hours
            //     ->count();

            // Check paid views per day limit from settings (SYSTEM-WIDE IP check)
            // This ensures each unique IP can only generate paid views X times per day across ALL links
            $paidViewsPerDay = (int) setting('paid_views_per_day', 1);
            // Use app timezone for today's date so timezone-aware day boundaries are respected
            $todayInAppTz = Carbon::now(config('app.timezone'))->toDateString();
            $todayClicksFromIp = LinkClick::where('ip_address', $clientIp)
                ->where('cpm_rate', '>', 0)  // Only count PAID views (not all clicks)
                ->whereDate('created_at', $todayInAppTz)
                ->count();

            \Log::info('Paid views per day check.', [
                'ip' => $clientIp,
                'today_in_app_tz' => $todayInAppTz,
                'app_timezone' => config('app.timezone'),
                'paid_clicks_today' => $todayClicksFromIp,
                'paid_views_per_day_limit' => $paidViewsPerDay,
            ]);
            
            $shouldPay = $todayClicksFromIp < $paidViewsPerDay;
            
            // Check if referrer is blocked
            $blockedReferrers = array_filter(array_map('trim', explode(',', setting('block_referrer_domains', ''))));
            $referrer = $request->header('referer');
            if ($referrer && !empty($blockedReferrers)) {
                $referrerHost = parse_url($referrer, PHP_URL_HOST);
                foreach ($blockedReferrers as $blocked) {
                    if ($referrerHost && stripos($referrerHost, $blocked) !== false) {
                        $shouldPay = false;
                        break;
                    }
                }
            }
            
            // Don't pay for bot traffic
            if ($isBot) {
                $shouldPay = false;
            }

            // Use default CPM from settings if not set
            if ($cpmRate == 0.0000) {
                $cpmRate = (float) setting('default_cpm_rate', 0.001);
            }
            
            // Fallback: ensure minimum CPM rate if setting is 0+
            if ($cpmRate <= 0) {
                $cpmRate = 0.001; // Minimum fallback CPM rate
                \Log::warning('CPM rate was 0 or negative, using fallback minimum.', ['cpmRate' => $cpmRate]);
            }

            // Store click data in session - will be recorded after all ad steps complete
            $pendingClickData = [
                'link_id' => $link->id,
                'ip_address' => $clientIp,
                'country_id' => $countryId,
                'country_iso_code' => $countryIsoCode,
                'cpm_rate' => $shouldPay ? $cpmRate : 0,
                'city' => $city,
                'referrer' => $request->header('referer') ?? 'Direct Access',
                'device_type' => $deviceType,
                'os' => $os,
                'browser' => $browser,
                'is_bot' => $isBot,
                'recent_click_count' => $recentClickCount + 1,
                'should_pay' => $shouldPay,
                'user_id' => $link->user_id,
                'timestamp' => now()->toDateTimeString(),
            ];
            
            session()->put('pending_click_' . $code, $pendingClickData);
            if (!empty($countryIsoCode)) {
                session()->put('visitor_country', strtoupper($countryIsoCode));
            }

            // Prioritize the campaign template associated with the link.
            $selectedCampaignTemplate = $link->campaignTemplate;

            // Detect visitor info for targeting
            $visitorInfo = VisitorDetectionService::detect($request);
            \Log::info('Visitor detected.', $visitorInfo);

            // If no campaign is assigned or the assigned one is inactive, find a random active template matching targeting
            if (!$selectedCampaignTemplate || !$selectedCampaignTemplate->is_active) {
                // Get all active templates and filter by targeting rules
                $activeTemplates = CampaignTemplate::where('is_active', true)->get();
                
                if ($activeTemplates->isEmpty()) {
                    \Log::warning('No active campaign templates found.');
                    return Redirect::to($link->original_url);
                }
                
                $matchingTemplates = $activeTemplates->filter(function($template) use ($visitorInfo) {
                    return VisitorDetectionService::matchesTargeting($visitorInfo, $template);
                });
                
                // Select random from matching templates, or fallback to any active if none match
                if ($matchingTemplates->isNotEmpty()) {
                    $selectedCampaignTemplate = $matchingTemplates->random();
                    \Log::info('Selected targeting-matched template.', ['template_id' => $selectedCampaignTemplate->id]);
                } else {
                    // Fallback: no targeting match, use any active template
                    $selectedCampaignTemplate = $activeTemplates->random();
                    \Log::info('No targeting match, using random template.', ['template_id' => $selectedCampaignTemplate?->id]);
                }
            } else {
                // Verify assigned template matches targeting
                if (!VisitorDetectionService::matchesTargeting($visitorInfo, $selectedCampaignTemplate)) {
                    \Log::info('Assigned template does not match targeting, finding alternative.');
                    $matchingTemplates = CampaignTemplate::where('is_active', true)
                        ->get()
                        ->filter(fn($t) => VisitorDetectionService::matchesTargeting($visitorInfo, $t));
                    
                    $selectedCampaignTemplate = $matchingTemplates->isNotEmpty() 
                        ? $matchingTemplates->random() 
                        : $selectedCampaignTemplate; // Keep original if no alternatives
                }
            }

            if ($selectedCampaignTemplate) {
                $routeParams = [
                    'link' => $link->code,
                    'stepNumber' => 1, // Always start at step 1
                    'campaignTemplateId' => $selectedCampaignTemplate->id,
                ];
                
                $generatedUrl = route('link.ad_step', $routeParams);
                \Log::info('Redirecting to ad step.', [
                    'routeParams' => $routeParams,
                    'generatedUrl' => $generatedUrl,
                ]);
                return redirect()->to($generatedUrl);
            } else {
                // If no active campaigns are found at all, redirect to the original URL.
                return Redirect::to($link->original_url);
            }
        }

        // If link not found, redirect to homepage with error
        return redirect('/')->with('error', 'Invalid short link.');
    }

    /**
     * Record click after all ad steps are completed and redirect to original URL.
     * This ensures clicks are only counted when visitors complete the entire ad flow.
     */
    public function recordClickAndRedirect(Request $request, Link $link)
    {
        if ($link->is_blocked) {
            return redirect('/')->with('error', 'This link has been blocked due to policy violation.');
        }

        if ($link->expires_at && Carbon::now()->isAfter($link->expires_at)) {
            return redirect('/')->with('error', 'This short link has expired.');
        }

        $code = $link->code;
        $pendingClickData = session()->get('pending_click_' . $code);
        
        // Security: Only record if session has valid pending click data
        if (!$pendingClickData || $pendingClickData['link_id'] !== $link->id) {
            \Log::warning('recordClickAndRedirect: No valid pending click data found.', ['code' => $code]);
            return Redirect::to($link->original_url);
        }

        // Server-side Turnstile / Captcha enforcement (prevents bots from skipping directly to /complete)
        $captchaService = app(\App\Services\CaptchaService::class);
        if ($captchaService->requiresShortlinkVerification($code)) {
            \Log::warning('recordClickAndRedirect: Blocked unverified captcha completion attempt.', ['code' => $code]);
            return redirect()->route('shortlink.redirect', $code)
                ->with('captcha_error', 'Please complete the security verification first.');
        }

        // Prevent duplicate recordings & consume one-time captcha session flag
        session()->forget('pending_click_' . $code);
        session()->forget('captcha_verified_' . $code);
        
        // === CLICK REDUCTION SYSTEM ===
        $isSkipped = false;
        $originalCpmRate = $pendingClickData['cpm_rate'];
        $originalShouldPay = $pendingClickData['should_pay'];
        
        if ($originalShouldPay && (bool) setting('click_reduction_enabled', false)) {
            $userId = $pendingClickData['user_id'];
            $guaranteeCount = (int) setting('click_guarantee_count', 5);
            
            // Count user's total paid clicks (not skipped)
            $userTotalPaidClicks = LinkClick::whereHas('link', fn($q) => $q->where('user_id', $userId))
                ->where('cpm_rate', '>', 0)
                ->where('is_skipped', false)
                ->count();
            
            // First X paid clicks are guaranteed
            if ($userTotalPaidClicks >= $guaranteeCount) {
                $ratio = (float) setting('click_record_ratio', 100) / 100;
                $randomValue = mt_rand(1, 10000) / 10000;
                $isSkipped = $randomValue > $ratio;
            }
        }
        
        // If skipped, set cpm_rate to 0 and mark as skipped
        $recordCpmRate = $isSkipped ? 0 : $originalCpmRate;
        $recordShouldPay = $isSkipped ? false : $originalShouldPay;
        // === END CLICK REDUCTION ===
        
        // Record the click to database
        $linkClick = $link->clicks()->create([
            'ip_address' => $pendingClickData['ip_address'],
            'country_id' => $pendingClickData['country_id'],
            'cpm_rate' => $recordCpmRate,
            'country' => $pendingClickData['country_iso_code'],
            'city' => $pendingClickData['city'],
            'referrer' => $pendingClickData['referrer'],
            'device_type' => $pendingClickData['device_type'],
            'os' => $pendingClickData['os'],
            'browser' => $pendingClickData['browser'],
            'is_bot' => $pendingClickData['is_bot'],
            'recent_click_count' => $pendingClickData['recent_click_count'],
            'is_skipped' => $isSkipped,
        ]);
        
        // Increment denormalized clicks counter on links table for fast Link Manager display & sorting
        $link->increment('clicks');

        \Log::info('Click recorded after ad flow completion.', [
            'link_id' => $link->id,
            'click_id' => $linkClick->id,
            'should_pay' => $recordShouldPay,
            'is_skipped' => $isSkipped
        ]);
        
        // Update user earnings ONLY if this is a paid view and NOT skipped
        if ($pendingClickData['user_id'] && $recordShouldPay && !$isSkipped) {
            $user = \App\Models\User::find($pendingClickData['user_id']);
            if ($user) {
                $cpmRate = $pendingClickData['cpm_rate'];
                $baseEarning = $cpmRate / 1000; // Base earning for a single click (no bonuses)
                $earning     = $baseEarning;
                $bonusAmount = 0.0; // Tracks total bonus earned this click for chart accuracy

                // Apply VIP Bonus
                if ($user->vipLevel && $user->vipLevel->cpm_bonus_percent > 0) {
                    $vipBonus     = $earning * ($user->vipLevel->cpm_bonus_percent / 100);
                    $bonusAmount += $vipBonus;
                    $earning     += $vipBonus;
                }

                // Apply Telegram Traffic Bonus (+10%)
                if ($user->hasTelegramBonus()) {
                    $telegramBonusService = app(\App\Services\TelegramBonusService::class);
                    $telegramBonus = $earning * ($telegramBonusService->getCpmBonusMultiplier() - 1);
                    $bonusAmount  += $telegramBonus;
                    $earning      += $telegramBonus;
                    \Log::info('Telegram bonus applied.', [
                        'user_id'        => $user->id,
                        'telegram_bonus' => $telegramBonus,
                    ]);
                }

                // Persist total bonus on the click record for accurate daily chart reporting
                if ($bonusAmount > 0) {
                    $linkClick->update(['bonus_amount' => $bonusAmount]);
                }

                // Atomically update user earnings to prevent race conditions under concurrent clicks
                \App\Models\User::where('id', $user->id)->increment('link_earnings', $earning);

                // Track monthly earnings for VIP level system & auto-promote VIP tiers
                \App\Models\User::where('id', $user->id)->increment('monthly_earnings', $earning);
                try {
                    \App\Models\UserVipHistory::getCurrentMonth($user->id)->addEarnings((float) $earning);
                } catch (\Throwable $e) {
                    \Log::warning('UserVipHistory update skipped: ' . $e->getMessage());
                }

                // Process referral earnings if enabled
                if ($user->referred_by_user_id && setting('enable_referrals', true)) {
                    $referrerUser = \App\Models\User::find($user->referred_by_user_id);
                    if ($referrerUser) {
                        $referralCommissionRate = (float) setting('referral_commission_rate', 15) / 100;
                        $commissionAmount = $earning * $referralCommissionRate;

                        \App\Models\User::where('id', $referrerUser->id)->increment('referral_earnings', $commissionAmount);

                        // Log each commission as a transaction row for accurate daily chart breakdown
                        \App\Models\ReferralTransaction::create([
                            'referrer_id'       => $referrerUser->id,
                            'referred_user_id'  => $user->id,
                            'link_click_id'     => $linkClick->id,
                            'base_click_earning' => $earning,
                            'amount'            => $commissionAmount,
                            'commission_rate'   => $referralCommissionRate,
                        ]);
                    }
                }

                // Telegram Traffic Verification - Increment counter and check
                if ($user->telegram_bonus_enabled) {
                    $telegramBonusService = app(\App\Services\TelegramBonusService::class);
                    $newClickCount = $telegramBonusService->incrementVerificationCounter($user);

                    if ($telegramBonusService->needsVerification($user->fresh())) {
                        \App\Jobs\VerifyTelegramTrafficJob::dispatch($user->fresh());
                        \Log::info('Telegram verification job dispatched.', [
                            'user_id'     => $user->id,
                            'click_count' => $newClickCount,
                        ]);
                    }
                }

                \Log::info('User earnings updated after ad completion.', [
                    'user_id'      => $user->id,
                    'base_earning' => $baseEarning,
                    'bonus_amount' => $bonusAmount,
                    'total'        => $earning,
                ]);
            }
        }

        
        // Redirect to the original destination URL
        return Redirect::to($link->original_url);
    }

    /**
     * Reklam adımlarını gösterir.
     */
    /**
     * Renders a specific ad step page for the given link.
     *
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse|\Illuminate\View\View
     */
    public function showAdStep(Request $request, Link $link, int $stepNumber)
    {
        $campaignTemplateId = $request->query('campaignTemplateId');

        \Log::info('showAdStep called.', [
            'link_code' => $link->code ?? 'N/A',
            'stepNumber' => $stepNumber,
            'campaignTemplateId' => $campaignTemplateId,
            'full_url' => $request->fullUrl(),
        ]);

        $adStepToDisplay = null;
        $campaignTemplate = null;

        if ($campaignTemplateId) {
            $campaignTemplate = CampaignTemplate::with('campaignTemplateSteps.campaignTemplateAds')->find($campaignTemplateId);
            \Log::info('CampaignTemplate lookup result.', [
                'campaignTemplateId' => $campaignTemplateId,
                'found' => $campaignTemplate ? true : false,
                'is_active' => $campaignTemplate?->is_active,
                'steps_count' => $campaignTemplate?->campaignTemplateSteps?->count() ?? 0,
            ]);
            
            if ($campaignTemplate) {
                $adStepToDisplay = $campaignTemplate->campaignTemplateSteps()->where('step_number', $stepNumber)->first();
                \Log::info('AdStep lookup result.', [
                    'step_number_requested' => $stepNumber,
                    'step_found' => $adStepToDisplay ? true : false,
                    'available_step_numbers' => $campaignTemplate->campaignTemplateSteps->pluck('step_number')->toArray(),
                ]);
            }
        } else {
            \Log::warning('showAdStep: No campaignTemplateId provided in query string.');
        }

        if (!$link || !$campaignTemplate || !$adStepToDisplay) {
            \Log::warning('showAdStep: Redirecting to homepage due to missing data.', [
                'has_link' => (bool) $link,
                'has_campaignTemplate' => (bool) $campaignTemplate,
                'has_adStepToDisplay' => (bool) $adStepToDisplay,
            ]);
            return redirect('/')->with('error', 'Invalid link, campaign, or step.');
        }

        if ($link->is_blocked) {
            return redirect('/')->with('error', 'This link has been blocked due to policy violation.');
        }

        if ($link->expires_at && Carbon::now()->isAfter($link->expires_at)) {
            return redirect('/')->with('error', 'This short link has expired.');
        }

        // Server-side enforcement: block jumping to step 2+ without passing step 1 Turnstile/Captcha
        if ($stepNumber > 1 && app(\App\Services\CaptchaService::class)->requiresShortlinkVerification($link->code)) {
            return redirect()->route('link.ad_step', [
                'link' => $link->code,
                'stepNumber' => 1,
                'campaignTemplateId' => $campaignTemplate->id,
            ])->with('captcha_error', 'Please complete the security check before continuing.');
        }

        // Zamanlama kontrolü (CampaignTemplate üzerinden)
        $now = Carbon::now();
        if ($campaignTemplate->start_date && $now->isBefore($campaignTemplate->start_date)) {
            return Redirect::to($link->original_url);
        }
        if ($campaignTemplate->end_date && $now->isAfter($campaignTemplate->end_date)) {
            return Redirect::to($link->original_url);
        }
        // Günlük tıklama limiti kontrolü (CampaignTemplate üzerinden)
        // CampaignTemplate'in kendi total_clicks veya daily_click_limit sütunları yoksa bu kontrol kaldırılmalı
        // veya Link modelindeki tıklamalar üzerinden yapılmalı.
        // Şimdilik bu kontrolü kaldırıyoruz, daha sonra CampaignTemplate modeline eklenebilir.
        // if ($campaignTemplate->daily_click_limit && $campaignTemplate->total_clicks >= $campaignTemplate->daily_click_limit) {
        //     return Redirect::to($link->original_url);
        // }

        // Adım gösterim sayısını artır (CampaignTemplate adımları için)
        // CampaignTemplateStep modelinde impressions sütunu yoksa bu satır kaldırılmalı
        // veya CampaignTemplateStep modeline impressions sütunu eklenmeli.
        // Şimdilik CampaignTemplateStep'in impressions'ı olmadığını varsayıyoruz.
        // if ($adStepToDisplay) {
        //     $adStepToDisplay->increment('impressions');
        //     $campaignTemplate->increment('total_impressions');
        // }

        // Reklam verilerini al (banner/interstitial) - popup hariç
        $adsData = $adStepToDisplay->campaignTemplateAds->filter(function($ad) {
            return $ad->ad_type !== \App\Enums\AdType::Popup;
        });

        // === POPUP SELECTION LOGIC ===
        // Priority: JS popup + URL popup can coexist. Only URL vs URL needs weighted selection.
        $popupsToShow = [];
        
        // 1. Check for JS popup code (from campaign template ads)
        $jsPopupCode = null;
        if ($adStepToDisplay->show_popup || $adStepToDisplay->show_linked_popup) {
            $jsPopupAd = $adStepToDisplay->campaignTemplateAds
                ->where('ad_type', \App\Enums\AdType::Popup)
                ->filter(fn($ad) => isset($ad->ad_data['js_code']) && !empty($ad->ad_data['js_code']))
                ->first();
            
            if ($jsPopupAd) {
                $jsPopupCode = $jsPopupAd->ad_data['js_code'];
                $popupsToShow[] = [
                    'type' => 'js',
                    'code' => $jsPopupCode,
                    'id' => $jsPopupAd->id,
                ];
                \Log::info('JS popup code found.', ['popup_id' => $jsPopupAd->id]);
            }
        }
        
        // 2. Check for URL popups (Admin and User)
        $adminPopupUrl = null;
        $userPopupUrl = null;
        $userPopupCampaignId = null;
        
        // Admin URL popup from campaign template
        if ($adStepToDisplay->show_popup || $adStepToDisplay->show_linked_popup) {
            $adminPopupAd = $adStepToDisplay->campaignTemplateAds
                ->where('ad_type', \App\Enums\AdType::Popup)
                ->filter(fn($ad) => isset($ad->ad_data['url']) && !empty($ad->ad_data['url']) && empty($ad->ad_data['js_code']))
                ->first();
            
            if ($adminPopupAd) {
                $adminPopupUrl = $adminPopupAd->ad_data['url'];
            }
        }
        
        // User URL popup from approved & paid AdCampaign
        if (setting('popup_user_campaigns_enabled', true)) {
            // Detect visitor info for targeting
            $popupVisitorInfo = VisitorDetectionService::detect($request);

            // Check if link owner has Telegram bonus enabled
            $linkOwnerHasTelegramBonus = $link->user?->telegram_bonus_enabled ?? false;

            // Get all eligible, active, approved, paid campaigns matching schedule, depletion & targeting
            $matchingCampaigns = AdCampaign::where('campaign_type', 'user')
                ->where('approval_status', 'approved')
                ->where('payment_status', 'paid')
                ->where('is_active', true)
                ->get()
                ->filter(function (AdCampaign $campaign) use ($popupVisitorInfo, $now) {
                    if (!$campaign->canServeNow($now)) {
                        return false;
                    }

                    $rules = is_array($campaign->targeting_rules)
                        ? $campaign->targeting_rules
                        : (array) ($campaign->targeting_rules ?? []);

                    if (empty($rules['popup_url']) && empty($rules['url'])) {
                        return false;
                    }

                    return VisitorDetectionService::matchesRules($popupVisitorInfo, $rules);
                });

            // Priority-based campaign selection (randomized within priority tier for fair rotation)
            $userPopupCampaign = null;

            if ($matchingCampaigns->isNotEmpty()) {
                if ($linkOwnerHasTelegramBonus) {
                    $telegramPool = $matchingCampaigns->where('is_telegram_promotion', true);
                    $userPopupCampaign = $telegramPool->isNotEmpty()
                        ? $telegramPool->random()
                        : $matchingCampaigns->random();
                } else {
                    $standardPool = $matchingCampaigns->where('is_telegram_promotion', false);
                    $userPopupCampaign = $standardPool->isNotEmpty()
                        ? $standardPool->random()
                        : $matchingCampaigns->random();
                }
            }

            if ($userPopupCampaign && $userPopupCampaign->popup_url) {
                $userPopupUrl = $userPopupCampaign->popup_url;
                $userPopupCampaignId = $userPopupCampaign->id;
                \Log::info('User popup campaign selected.', ['campaign_id' => $userPopupCampaign->id]);
            }
        }
        
        // 3. Select URL popup (weighted selection if both exist)
        $selectedUrlPopup = null;
        if ($adminPopupUrl && $userPopupUrl) {
            // Both exist - weighted random selection
            $adminWeight = (int) setting('popup_admin_weight', 70);
            $selectedUrlPopup = (rand(1, 100) <= $adminWeight)
                ? ['url' => $adminPopupUrl, 'source' => 'admin', 'campaign_id' => null]
                : ['url' => $userPopupUrl, 'source' => 'user', 'campaign_id' => $userPopupCampaignId];
            \Log::info('URL popup selected by weight.', ['source' => $selectedUrlPopup['source'], 'admin_weight' => $adminWeight]);
        } elseif ($adminPopupUrl) {
            $selectedUrlPopup = ['url' => $adminPopupUrl, 'source' => 'admin', 'campaign_id' => null];
        } elseif ($userPopupUrl) {
            $selectedUrlPopup = ['url' => $userPopupUrl, 'source' => 'user', 'campaign_id' => $userPopupCampaignId];
        }
        
        if ($selectedUrlPopup) {
            $popupsToShow[] = [
                'type' => 'url',
                'url' => $selectedUrlPopup['url'],
                'source' => $selectedUrlPopup['source'],
                'campaign_id' => $selectedUrlPopup['campaign_id'],
            ];

            // Record impression on selected user campaign (deduplicated per session + campaign + step)
            if (($selectedUrlPopup['source'] ?? null) === 'user' && !empty($selectedUrlPopup['campaign_id'])) {
                $impKey = "popup_imp_{$link->code}_{$stepNumber}_{$selectedUrlPopup['campaign_id']}";
                if (!session()->has($impKey)) {
                    session()->put($impKey, true);
                    AdCampaign::where('id', $selectedUrlPopup['campaign_id'])->increment('total_impressions');
                }
            }
        }
        
        // Legacy variable for backward compatibility
        $userPopupAd = null;
        foreach ($popupsToShow as $popup) {
            if ($popup['type'] === 'url') {
                $userPopupAd = [
                    'id' => $popup['campaign_id'] ?? 0,
                    'ad_type' => \App\Enums\AdType::Popup,
                    'ad_data' => [
                        'url' => $popup['url'],
                        'source' => $popup['source'] ?? 'admin',
                    ],
                ];
                break;
            }
        }


        // Detect content category and select theme-specific view
        // (Only if Content Theme System is enabled in admin settings)
        $viewName = 'ad_banner_page';

        if (setting('content_themes_enabled', true)) {
            $detectionService = app(\App\Services\ContentDetectionService::class);
            $detectedCategory = $detectionService->detectAndPersist($link);

            // Per-category enable/disable checks
            $themeViewMap = [
                'adult'    => setting('content_theme_adult_enabled', true)    ? 'link_themes.adult'    : null,
                'gaming'   => setting('content_theme_gaming_enabled', true)   ? 'link_themes.gaming'   : null,
                'download' => setting('content_theme_download_enabled', true) ? 'link_themes.download' : null,
                'video'    => setting('content_theme_video_enabled', true)    ? 'link_themes.video'    : null,
            ];

            // If category is disabled (null) → fallback to standard page
            $resolvedView = $themeViewMap[$detectedCategory] ?? null;
            $viewName = $resolvedView ?? 'ad_banner_page';


            \Log::info('ContentDetection: view selected.', [
                'link_code' => $link->code,
                'category'  => $detectedCategory,
                'view'      => $viewName,
            ]);
        } else {
            \Log::info('ContentDetection: themes disabled, using default view.', [
                'link_code' => $link->code,
            ]);
        }


        // Get third-party ad codes for this step from Site Settings
        $thirdPartyAdCodes = setting("thirdparty_ads_step_{$stepNumber}", []);
        // Decode if stored as JSON string
        if (is_string($thirdPartyAdCodes)) {
            $thirdPartyAdCodes = json_decode($thirdPartyAdCodes, true) ?? [];
        }

        return view($viewName, [
            'link' => $link,
            'campaignOrTemplate' => $campaignTemplate,
            'adStep' => $adStepToDisplay,
            'stepNumber' => $stepNumber,
            'originalUrl' => $link->original_url,
            'adsData' => $adsData,
            'userPopupAd' => $userPopupAd,
            'popupsToShow' => $popupsToShow, // New: array of all popups to show
            'thirdPartyAdCodes' => $thirdPartyAdCodes, // Third-party JS codes for this step
            'isFromTemplate' => true,
        ]);
    }


    /**
     * Reklam tıklamalarını takip eder.
     */
    public function trackAdClick(Request $request, string $adType, int $adId)
    {
        if (!in_array($adType, ['banner', 'popup', 'html', 'third_party'], true)) {
            return response()->json(['success' => false, 'message' => 'Invalid ad type.'], 422);
        }

        // 1. User self-serve Pop-under AdCampaign click tracking (with anti-fraud IP/session dedup)
        $userCampaignId = (int) ($request->query('userPopupCampaignId') ?: $request->input('userPopupCampaignId') ?: 0);
        if ($adType === 'popup' && ($userCampaignId > 0 || $request->query('source') === 'user')) {
            $targetCampaignId = $userCampaignId > 0 ? $userCampaignId : $adId;
            $popupCampaign = AdCampaign::where('campaign_type', 'user')->find($targetCampaignId);

            if ($popupCampaign) {
                $clientIp = $this->getClientIp($request);
                $dedupKey = "ad_popup_click:{$popupCampaign->id}:{$clientIp}";

                if (\Illuminate\Support\Facades\Cache::add($dedupKey, 1, now()->addHour())) {
                    $popupCampaign->recordClick();
                    \Log::info('User Popup AdCampaign click recorded.', [
                        'campaign_id' => $popupCampaign->id,
                        'total_clicks' => $popupCampaign->total_clicks,
                        'is_active' => $popupCampaign->is_active,
                    ]);
                }

                return response()->json(['success' => true, 'message' => 'User popup click tracked.']);
            }
        }

        // 2. Admin CampaignTemplateAd click tracking
        $ad = CampaignTemplateAd::find($adId);
        if ($ad) {
            \Log::info('CampaignTemplateAd clicked.', ['ad_id' => $adId, 'ad_type' => $adType]);
            return response()->json(['success' => true, 'message' => 'Template ad click tracked.']);
        }

        return response()->json(['success' => true, 'message' => 'No matching ad record required tracking.']);
    }


    /**
     * Get the client's IP address from various headers.
     *
     * @param \Illuminate\Http\Request $request
     * @return string
     */
    private function getClientIp(Request $request): string
    {
        return (string) ($request->ip() ?: '127.0.0.1');
    }
}
