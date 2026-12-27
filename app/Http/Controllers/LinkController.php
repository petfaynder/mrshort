<?php

namespace App\Http\Controllers;

use App\Enums\AdType;
use App\Models\AdCampaign;
use App\Models\BlogPost;
use App\Models\CampaignTemplate;
use App\Models\CampaignTemplateAd;
use App\Models\Country;
use App\Models\CpmRate;
use App\Models\Link;
use App\Models\LinkClick;
use App\Models\ReferralTransaction;
use App\Models\User;
use App\Models\UserVipHistory;
use App\Services\CaptchaService;
use App\Services\ContentDetectionService;
use App\Services\GamificationService;
use App\Services\GeoIPService;
use App\Services\LinkValidationService;
use App\Services\TelegramBonusService;
use App\Services\VisitorDetectionService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Jenssegers\Agent\Agent;
use Laravel\Sanctum\PersonalAccessToken;

class LinkController extends Controller
{
    public function store(Request $request)
    {
        $rawUrl = trim((string) $request->input('original_url', ''));
        if ($rawUrl !== '' && !preg_match('~^https?://~i', $rawUrl)) {
            $request->merge(['original_url' => 'https://' . $rawUrl]);
        }

        $request->validate([
            'original_url' => 'required|url|max:2048',
        ]);

        $captchaService = app(CaptchaService::class);
        if ($captchaService->shouldShow('home_shortener')) {
            $token = $request->input($captchaService->getTokenFieldName());
            if (!$captchaService->verify($token, $this->getClientIp($request))) {
                return redirect('/')->withErrors(['captcha' => 'Please complete the security verification.'])->withInput();
            }
        }

        $validator = app(LinkValidationService::class);
        $errors = $validator->validate($request->input('original_url'));
        if (!empty($errors)) {
            return redirect('/')->withErrors(['original_url' => $errors[0]]);
        }

        $safetyErrors = $validator->checkUrlSafety($request->input('original_url'));
        if (!empty($safetyErrors)) {
            return redirect('/')->withErrors(['original_url' => $safetyErrors[0]]);
        }

        $code = $this->generateUniqueShortCode();

        $link = Link::create([
            'user_id'      => auth()->id(),
            'original_url' => $request->input('original_url'),
            'code'         => $code,
        ]);

        return redirect('/')->with('success', 'Link shortened: ' . $link->shortLink());
    }

    /**
     * Industry-Standard Quick GET API (/api?api=TOKEN&url=https://...&alias=optional&format=text)
     * Compatible with AdLinkFly, ShrinkMe, Exe.io, Telegram Auto-Shortener Bots, ShareX & JDownloader.
     */
    public function quickApi(Request $request)
    {
        $format = strtolower((string) $request->query('format', 'json'));
        $apiToken = trim((string) $request->query('api', ''));
        $rawUrl = trim((string) $request->query('url', ''));
        $customAlias = trim((string) ($request->query('alias', '') ?: $request->query('custom', '')));

        $respondError = function (string $message, int $status = 400) use ($format) {
            if ($format === 'text') {
                return response('', $status)->header('Content-Type', 'text/plain; charset=UTF-8');
            }
            return response()->json([
                'status' => 'error',
                'success' => false,
                'message' => $message,
                'shortenedUrl' => '',
            ], $status);
        };

        if ($apiToken === '') {
            return $respondError('Missing API token.', 401);
        }

        $user = null;
        $pat = PersonalAccessToken::findToken($apiToken);
        if ($pat && $pat->tokenable instanceof User) {
            $user = $pat->tokenable;
        } else {
            // Also support referral_code quick token if user passes their publisher token
            $user = User::where('referral_code', $apiToken)->first();
        }

        if (!$user) {
            return $respondError('Invalid API token.', 401);
        }

        if (in_array($user->status, ['banned', 'deactivated'], true)) {
            return $respondError('Account is suspended or deactivated.', 403);
        }

        if ($rawUrl !== '' && !preg_match('~^https?://~i', $rawUrl)) {
            $rawUrl = 'https://' . $rawUrl;
        }

        if ($rawUrl === '' || strlen($rawUrl) > 2048 || !filter_var($rawUrl, FILTER_VALIDATE_URL)) {
            return $respondError('Invalid destination URL.', 422);
        }

        $validator = app(LinkValidationService::class);
        $errors = $validator->validate($rawUrl);
        if (!empty($errors)) {
            return $respondError($errors[0], 422);
        }
        $safetyErrors = $validator->checkUrlSafety($rawUrl);
        if (!empty($safetyErrors)) {
            return $respondError($safetyErrors[0], 422);
        }

        if ($customAlias !== '') {
            $minAlias = max(3, (int) setting('alias_min_length', 4));
            $maxAlias = max($minAlias, (int) setting('alias_max_length', 16));
            if (
                !preg_match('/^[A-Za-z0-9_-]+$/', $customAlias)
                || strlen($customAlias) < $minAlias
                || strlen($customAlias) > $maxAlias
                || $this->isAliasReservedOrTaken($customAlias)
            ) {
                return $respondError('Alias is invalid, reserved, or already taken.', 422);
            }
            $link = Link::create([
                'user_id' => $user->id,
                'original_url' => $rawUrl,
                'code' => $customAlias,
            ]);
        } else {
            $link = Link::where('user_id', $user->id)->where('original_url', $rawUrl)->first();
            if (!$link) {
                $link = Link::create([
                    'user_id' => $user->id,
                    'original_url' => $rawUrl,
                    'code' => $this->generateUniqueShortCode(),
                ]);
            }
        }

        $shortUrl = $link->shortLink();

        if ($format === 'text') {
            return response($shortUrl, 200)->header('Content-Type', 'text/plain; charset=UTF-8');
        }

        return response()->json([
            'status' => 'success',
            'success' => true,
            'message' => '',
            'shortenedUrl' => $shortUrl,
            'short_link' => $shortUrl,
            'code' => $link->code,
            'original_url' => $link->original_url,
        ]);
    }

    public function apiStore(Request $request)
    {
        if ($request->user() && in_array($request->user()->status, ['banned', 'deactivated'], true)) {
            return response()->json(['success' => false, 'message' => 'Your account is not active.'], 403);
        }

        $rawUrl = trim((string) $request->input('url', ''));
        if ($rawUrl !== '' && !preg_match('~^https?://~i', $rawUrl)) {
            $request->merge(['url' => 'https://' . $rawUrl]);
        }

        $minAlias = max(3, (int) setting('alias_min_length', 4));
        $maxAlias = max($minAlias, (int) setting('alias_max_length', 16));

        $request->validate([
            'url' => 'required|url|max:2048',
            'alias' => "nullable|string|alpha_dash|min:{$minAlias}|max:{$maxAlias}",
            'password' => 'nullable|string|min:3|max:64',
            'expires_at' => 'nullable|date|after:now',
        ]);

        if ($request->routeIs('guest.shorten')) {
            $captchaService = app(CaptchaService::class);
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

        $validator = app(LinkValidationService::class);
        $errors = $validator->validate($request->input('url'));
        if (!empty($errors)) {
            return response()->json(['success' => false, 'message' => $errors[0]], 422);
        }

        $safetyErrors = $validator->checkUrlSafety($request->input('url'));
        if (!empty($safetyErrors)) {
            return response()->json(['success' => false, 'message' => $safetyErrors[0]], 422);
        }

        $customAlias = trim((string) $request->input('alias', ''));
        if ($customAlias !== '') {
            if ($this->isAliasReservedOrTaken($customAlias)) {
                return response()->json(['success' => false, 'message' => 'The requested alias is already taken or reserved.'], 422);
            }
            $code = $customAlias;
        } else {
            $code = $this->generateUniqueShortCode();
        }

        $rawPassword = $request->input('password');

        $link = Link::create([
            'user_id' => auth()->id(),
            'original_url' => $request->input('url'),
            'code' => $code,
            'password' => !empty($rawPassword) ? Hash::make($rawPassword) : null,
            'expires_at' => $request->input('expires_at') ?: null,
        ]);

        return response()->json([
            'success' => true,
            'short_link' => $link->shortLink(),
            'shortenedUrl' => $link->shortLink(),
            'code' => $link->code,
            'original_url' => $link->original_url,
        ]);
    }

    /**
     * Authenticated API: List publisher's shortened links (GET /api/links)
     */
    public function apiList(Request $request)
    {
        if (in_array($request->user()?->status, ['banned', 'deactivated'], true)) {
            return response()->json(['success' => false, 'message' => 'Your account is not active.'], 403);
        }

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
            'is_protected' => !empty($link->password),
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
        if (in_array($request->user()?->status, ['banned', 'deactivated'], true)) {
            return response()->json(['success' => false, 'message' => 'Your account is not active.'], 403);
        }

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

        $devices = $link->clicks()
            ->whereNotNull('device_type')
            ->selectRaw('device_type, COUNT(*) as count')
            ->groupBy('device_type')
            ->orderByDesc('count')
            ->pluck('count', 'device_type');

        $referrers = $link->clicks()
            ->whereNotNull('referrer')
            ->selectRaw('referrer, COUNT(*) as count')
            ->groupBy('referrer')
            ->orderByDesc('count')
            ->limit(10)
            ->pluck('count', 'referrer');

        $statsPayload = [
            'code' => $link->code,
            'short_link' => $link->shortLink(),
            'original_url' => $link->original_url,
            'total_clicks' => $totalClicks,
            'paid_clicks' => $paidClicks,
            'unique_clicks' => $uniqueClicks,
            'earnings' => round($earnings, 6),
            'countries' => $countries,
            'devices' => $devices,
            'referrers' => $referrers,
            'created_at' => $link->created_at?->toIso8601String(),
        ];

        return response()->json(array_merge(
            ['success' => true, 'data' => $statsPayload],
            $statsPayload
        ));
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
            ->limit(10)
            ->get();

        $topReferrers = $link->clicks()
            ->selectRaw("COALESCE(NULLIF(referrer, ''), 'Direct Access') as label, COUNT(*) as total")
            ->groupBy('label')
            ->orderByDesc('total')
            ->limit(10)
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
     * Verify password for password-protected shortlinks (POST /link/{code}/unlock)
     */
    public function unlockPassword(Request $request, string $code)
    {
        $link = Link::where('code', $code)->firstOrFail();

        $request->validate([
            'password' => 'required|string|max:128',
        ]);

        $provided = (string) $request->input('password', '');
        $stored = (string) ($link->password ?? '');

        $matches = false;
        if ($stored !== '') {
            if (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$argon2')) {
                $matches = Hash::check($provided, $stored);
            } else {
                $matches = hash_equals($stored, $provided);
            }
        }

        if (!$matches) {
            return back()->withErrors(['password' => 'Incorrect password. Please try again.']);
        }

        session()->put('link_unlocked_' . $link->code, true);

        return redirect()->route('shortlink.redirect', $link->code);
    }

    public function showCaptcha(string $code)
    {
        $link = Link::where('code', $code)->first();

        if (!$link) {
            abort(404);
        }

        return redirect()->route('shortlink.redirect', $link->code);
    }

    public function verifyCaptcha(Request $request, string $code)
    {
        $link = Link::where('code', $code)->first();

        if (!$link) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Link not found'], 404);
            }
            abort(404);
        }

        $canonicalCode = $link->code;

        $rawRedirect = (string) $request->input('redirect_to', '');
        $redirectTo = route('shortlink.redirect', $canonicalCode);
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

        $captchaService = app(CaptchaService::class);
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

        session()->put('captcha_verified_' . $canonicalCode, true);

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect($redirectTo);
    }

    /**
     * Entry point for /{code}: validates status/password, resolves GeoIP + CPM, and starts Step 1.
     */
    public function redirect(Request $request, Agent $agent, string $code)
    {
        $link = Cache::remember("link:code:{$code}", 120, function () use ($code) {
            return Link::with('campaignTemplate')->where('code', $code)->first();
        });

        if (!$link) {
            abort(404);
        }

        $canonicalCode = $link->code;

        if ($link->is_blocked) {
            return response()->view('errors.blocked-link', ['code' => $canonicalCode], 403);
        }

        if ($link->expires_at && Carbon::now()->isAfter($link->expires_at)) {
            return response()->view('errors.expired-link', ['code' => $canonicalCode], 410);
        }

        if (!empty($link->password) && !session()->get('link_unlocked_' . $canonicalCode, false)) {
            return response()->view('link_password', ['link' => $link]);
        }

        if (
            filter_var(setting('wordpress_enabled', false), FILTER_VALIDATE_BOOLEAN)
            && (bool) $link->use_wordpress
            && !$request->boolean('wp_done')
        ) {
            $wpDomain = rtrim(trim((string) setting('wordpress_domain', '')), '/');
            if ($wpDomain !== '' && preg_match('~^https?://~i', $wpDomain) && filter_var($wpDomain, FILTER_VALIDATE_URL)) {
                return Redirect::away($wpDomain . '/?' . http_build_query([
                    'mrshort_code' => $canonicalCode,
                    'code' => $canonicalCode,
                ]));
            }
        }

        $clientIp = $this->getClientIp($request);
        $geo = app(GeoIPService::class)->getCountryInfo($clientIp, $request);
        $countryIsoCode = $geo['country_code'] ?? null;
        $countryId = $geo['country_id'] ?? null;
        $isTor = (bool) ($geo['is_tor'] ?? false);

        $cpmRate = 0.0;
        if ($countryIsoCode) {
            $countryPricing = Cache::remember("geo_country_cpm:{$countryIsoCode}", 300, function () use ($countryIsoCode) {
                $countryModel = Country::with('cpmTier')->where('iso_code', $countryIsoCode)->first();
                if (!$countryModel) {
                    return null;
                }
                $countryCpmRate = CpmRate::where('country_id', $countryModel->id)->first();
                if ($countryCpmRate && (float) $countryCpmRate->publisher_rate > 0) {
                    return ['id' => $countryModel->id, 'cpm' => (float) $countryCpmRate->publisher_rate];
                }
                if ($countryModel->cpmTier && (float) $countryModel->cpmTier->publisher_cpm_rate > 0) {
                    return ['id' => $countryModel->id, 'cpm' => (float) $countryModel->cpmTier->publisher_cpm_rate];
                }
                return ['id' => $countryModel->id, 'cpm' => 0.0];
            });

            if ($countryPricing) {
                $countryId = $countryPricing['id'];
                if ($countryPricing['cpm'] > 0) {
                    $cpmRate = (float) $countryPricing['cpm'];
                }
            }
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

        $appTz = config('app.timezone') ?: 'UTC';
        $dayStart = Carbon::now($appTz)->startOfDay()->utc();
        $dayEnd = Carbon::now($appTz)->endOfDay()->utc();

        $paidViewsPerDay = max(1, (int) setting('paid_views_per_day', 1));
        $todayClicksFromIp = LinkClick::where('ip_address', $clientIp)
            ->where('cpm_rate', '>', 0)
            ->where('is_skipped', false)
            ->whereBetween('created_at', [$dayStart, $dayEnd])
            ->count();

        $recentClickCount = LinkClick::where('link_id', $link->id)
            ->where('ip_address', $clientIp)
            ->whereBetween('created_at', [$dayStart, $dayEnd])
            ->count();

        $shouldPay = $todayClicksFromIp < $paidViewsPerDay;

        $rawReferer = (string) $request->header('referer', '');
        $uaString = (string) $request->userAgent();
        if ($rawReferer === '' && (stripos($uaString, 'Telegram') !== false || $request->header('X-Requested-With') === 'org.telegram.messenger')) {
            $resolvedReferrer = 'Telegram App (t.me)';
        } else {
            $resolvedReferrer = $rawReferer !== '' ? Str::limit($rawReferer, 250, '') : 'Direct Access';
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

        if ($isBot) {
            $shouldPay = false;
        }

        if ($cpmRate <= 0.0) {
            $cpmRate = max(0.0, (float) setting('default_cpm_rate', 1.50));
        }

        $visitorInfo = VisitorDetectionService::detect($request);
        $selectedCampaignTemplate = $this->resolveCampaignTemplate($link, $visitorInfo);

        if (!$selectedCampaignTemplate) {
            return Redirect::to($link->original_url);
        }

        $orderedSteps = $selectedCampaignTemplate->campaignTemplateSteps()->orderBy('step_number')->get();
        $firstStepNumber = (int) ($orderedSteps->first()?->step_number ?? 1);

        $pendingClickData = [
            'link_id' => $link->id,
            'ip_address' => $clientIp,
            'country_id' => $countryId,
            'country_iso_code' => $countryIsoCode,
            'cpm_rate' => $shouldPay ? $cpmRate : 0,
            'city' => null,
            'referrer' => $resolvedReferrer,
            'device_type' => $deviceType,
            'os' => $os,
            'browser' => $browser,
            'is_bot' => $isBot,
            'recent_click_count' => $recentClickCount + 1,
            'should_pay' => $shouldPay,
            'user_id' => $link->user_id,
            'campaign_template_id' => $selectedCampaignTemplate->id,
            'steps_started' => [],
            'timestamp' => now()->toDateTimeString(),
        ];

        session()->put('pending_click_' . $canonicalCode, $pendingClickData);

        return redirect()->to(route('link.ad_step', [
            'link' => $canonicalCode,
            'stepNumber' => $firstStepNumber,
            'campaignTemplateId' => $selectedCampaignTemplate->id,
        ]));
    }

    /**
     * Record click after all ad steps & timers are completed and redirect to original URL.
     */
    public function recordClickAndRedirect(Request $request, Link $link)
    {
        $code = $link->code;

        if ($link->is_blocked) {
            return response()->view('errors.blocked-link', ['code' => $code], 403);
        }

        if ($link->expires_at && Carbon::now()->isAfter($link->expires_at)) {
            return response()->view('errors.expired-link', ['code' => $code], 410);
        }

        if (!empty($link->password) && !session()->get('link_unlocked_' . $code, false)) {
            return redirect()->route('shortlink.redirect', $code);
        }

        $pendingClickData = session()->get('pending_click_' . $code);
        if (!$pendingClickData || (int) ($pendingClickData['link_id'] ?? 0) !== (int) $link->id) {
            return redirect()->route('shortlink.redirect', $code);
        }

        $captchaService = app(CaptchaService::class);
        if ($captchaService->requiresShortlinkVerification($code)) {
            return redirect()->route('shortlink.redirect', $code)
                ->with('captcha_error', 'Please complete the security verification first.');
        }

        // Server-side multi-step & countdown timer enforcement (blocks 50ms FastForward/bypass scripts in production)
        $enforceTimers = filter_var(setting('enforce_server_step_timers', !app()->runningUnitTests()), FILTER_VALIDATE_BOOLEAN);
        if ($enforceTimers && !empty($pendingClickData['campaign_template_id'])) {
            $template = CampaignTemplate::with('campaignTemplateSteps')->find($pendingClickData['campaign_template_id']);
            if ($template && $template->campaignTemplateSteps->isNotEmpty()) {
                $stepsStarted = (array) ($pendingClickData['steps_started'] ?? []);
                $nowTs = now()->timestamp;
                foreach ($template->campaignTemplateSteps->sortBy('step_number') as $tplStep) {
                    $sNum = (int) $tplStep->step_number;
                    $startedAt = $stepsStarted[$sNum] ?? null;
                    $requiredWait = max(0, ((int) ($tplStep->wait_time ?? 0)) - 2);
                    if ($startedAt === null || ($nowTs - (int) $startedAt) < $requiredWait) {
                        return redirect()->route('link.ad_step', [
                            'link' => $code,
                            'stepNumber' => $sNum,
                            'campaignTemplateId' => $template->id,
                        ]);
                    }
                }
            }
        }

        session()->forget('pending_click_' . $code);
        session()->forget('captcha_verified_' . $code);

        $clientIp = (string) ($pendingClickData['ip_address'] ?? $this->getClientIp($request));
        $originalCpmRate = (float) ($pendingClickData['cpm_rate'] ?? 0);
        $originalShouldPay = (bool) ($pendingClickData['should_pay'] ?? false);

        // Atomic IP daily payout cap verification under lock (prevents 50-tab TOCTOU multi-payout bypass)
        if ($originalShouldPay && $originalCpmRate > 0) {
            $paidViewsPerDay = max(1, (int) setting('paid_views_per_day', 1));
            $appTz = config('app.timezone') ?: 'UTC';
            $dayStart = Carbon::now($appTz)->startOfDay()->utc();
            $dayEnd = Carbon::now($appTz)->endOfDay()->utc();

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
            } catch (\Throwable $e) {
                $withinCap = $checkIpLimit();
            }

            if (!$withinCap) {
                $originalShouldPay = false;
                $originalCpmRate = 0.0;
            }
        }

        // Click reduction system (O(1) bounded guarantee check)
        $isSkipped = false;
        if ($originalShouldPay && (bool) setting('click_reduction_enabled', false) && !empty($pendingClickData['user_id'])) {
            $userId = (int) $pendingClickData['user_id'];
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

        $recordCpmRate = ($isSkipped || !$originalShouldPay) ? 0.0 : $originalCpmRate;
        $recordShouldPay = !$isSkipped && $originalShouldPay && $recordCpmRate > 0;

        $linkClick = $link->clicks()->create([
            'user_id' => $link->user_id,
            'ip_address' => $clientIp,
            'country_id' => $pendingClickData['country_id'] ?? null,
            'cpm_rate' => $recordCpmRate,
            'country' => $pendingClickData['country_iso_code'] ?? null,
            'city' => $pendingClickData['city'] ?? null,
            'referrer' => $pendingClickData['referrer'] ?? 'Direct Access',
            'device_type' => $pendingClickData['device_type'] ?? 'Desktop',
            'os' => $pendingClickData['os'] ?? 'Other',
            'browser' => $pendingClickData['browser'] ?? 'Other',
            'is_bot' => (bool) ($pendingClickData['is_bot'] ?? false),
            'recent_click_count' => (int) ($pendingClickData['recent_click_count'] ?? 1),
            'is_skipped' => $isSkipped,
        ]);

        $link->increment('clicks');

        if (!empty($pendingClickData['user_id']) && $recordShouldPay) {
            $user = User::with('vipLevel')->find($pendingClickData['user_id']);
            if ($user && !in_array($user->status, ['banned', 'deactivated'], true)) {
                $baseEarning = $recordCpmRate / 1000;
                $bonusAmount = 0.0;

                // 1. VIP Tier CPM Bonus (additive on base earning)
                if ($user->vipLevel && (float) $user->vipLevel->cpm_bonus_percent > 0) {
                    $bonusAmount += $baseEarning * ((float) $user->vipLevel->cpm_bonus_percent / 100);
                }

                // 2. Active Inventory CPM / Ad Priority Booster
                $boosterPercent = $user->getActiveBoosterPercent('cpm_booster');
                if ($boosterPercent > 0) {
                    $bonusAmount += $baseEarning * ($boosterPercent / 100);
                }

                // 3. Verified Telegram Traffic Bonus (+10% on base earning)
                if ($user->hasTelegramBonus()) {
                    $telegramBonusService = app(TelegramBonusService::class);
                    $bonusAmount += $baseEarning * ($telegramBonusService->getCpmBonusMultiplier() - 1);
                }

                $earning = $baseEarning + $bonusAmount;

                if ($bonusAmount > 0) {
                    $linkClick->update(['bonus_amount' => $bonusAmount]);
                }

                User::where('id', $user->id)->increment('link_earnings', $earning);
                User::where('id', $user->id)->increment('monthly_earnings', $earning);

                try {
                    UserVipHistory::getCurrentMonth($user->id)->addEarnings((float) $earning);
                } catch (\Throwable $e) {
                    Log::debug('UserVipHistory update skipped: ' . $e->getMessage());
                }

                // Process referral commission if enabled and referrer is active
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
                                    'referrer_id'        => $referrerUser->id,
                                    'referred_user_id'   => $user->id,
                                    'link_click_id'      => $linkClick->id,
                                    'base_click_earning' => $earning,
                                    'amount'             => $commissionAmount,
                                    'commission_rate'    => $commissionDecimal,
                                ]);
                            }
                        }
                    }
                }

                // Telegram traffic periodic verification
                if ($user->telegram_bonus_enabled) {
                    $telegramBonusService = app(TelegramBonusService::class);
                    $telegramBonusService->incrementVerificationCounter($user);
                    $freshUser = $user->fresh();
                    if ($freshUser && $telegramBonusService->needsVerification($freshUser)) {
                        \App\Jobs\VerifyTelegramTrafficJob::dispatch($freshUser);
                    }
                }
            }
        }

        return Redirect::to($link->original_url);
    }

    /**
     * Render a specific interstitial ad step for the shortlink.
     */
    public function showAdStep(Request $request, Link $link, int $stepNumber)
    {
        $code = $link->code;

        if ($link->is_blocked) {
            return response()->view('errors.blocked-link', ['code' => $code], 403);
        }

        if ($link->expires_at && Carbon::now()->isAfter($link->expires_at)) {
            return response()->view('errors.expired-link', ['code' => $code], 410);
        }

        if (!empty($link->password) && !session()->get('link_unlocked_' . $code, false)) {
            return response()->view('link_password', ['link' => $link]);
        }

        $campaignTemplateId = $request->query('campaignTemplateId');
        $campaignTemplate = $campaignTemplateId
            ? CampaignTemplate::with(['campaignTemplateSteps' => fn ($q) => $q->orderBy('step_number'), 'campaignTemplateSteps.campaignTemplateAds'])->find($campaignTemplateId)
            : null;

        $orderedSteps = $campaignTemplate?->campaignTemplateSteps ?? collect();
        $adStepToDisplay = $orderedSteps->firstWhere('step_number', $stepNumber);

        if (!$campaignTemplate || !$adStepToDisplay) {
            return redirect()->route('shortlink.redirect', $code);
        }

        $firstStepNum = (int) ($orderedSteps->first()?->step_number ?? 1);

        // Enforce Step 1 Turnstile/Captcha before Step 2+
        if ($stepNumber > $firstStepNum && app(CaptchaService::class)->requiresShortlinkVerification($code)) {
            return redirect()->route('link.ad_step', [
                'link' => $code,
                'stepNumber' => $firstStepNum,
                'campaignTemplateId' => $campaignTemplate->id,
            ])->with('captcha_error', 'Please complete the security check before continuing.');
        }

        // Enforce previous step completion & timer in production
        $pendingKey = 'pending_click_' . $code;
        $pendingData = session()->get($pendingKey);
        $enforceTimers = filter_var(setting('enforce_server_step_timers', !app()->runningUnitTests()), FILTER_VALIDATE_BOOLEAN);

        if ($enforceTimers && $pendingData && $stepNumber > $firstStepNum) {
            $stepsStarted = (array) ($pendingData['steps_started'] ?? []);
            $nowTs = now()->timestamp;
            foreach ($orderedSteps as $prevStep) {
                $pNum = (int) $prevStep->step_number;
                if ($pNum >= $stepNumber) {
                    break;
                }
                $startedAt = $stepsStarted[$pNum] ?? null;
                $requiredWait = max(0, ((int) ($prevStep->wait_time ?? 0)) - 2);
                if ($startedAt === null || ($nowTs - (int) $startedAt) < $requiredWait) {
                    return redirect()->route('link.ad_step', [
                        'link' => $code,
                        'stepNumber' => $pNum,
                        'campaignTemplateId' => $campaignTemplate->id,
                    ]);
                }
            }
        }

        // Record step start timestamp (keep earliest start timestamp for current step so refresh doesn't cheat or break)
        if ($pendingData) {
            $pendingData['campaign_template_id'] = $campaignTemplate->id;
            $pendingData['steps_started'][$stepNumber] ??= now()->timestamp;
            session()->put($pendingKey, $pendingData);
        }

        $now = Carbon::now();
        if ($campaignTemplate->start_date && $now->isBefore($campaignTemplate->start_date)) {
            return Redirect::to($link->original_url);
        }
        if ($campaignTemplate->end_date && $now->isAfter($campaignTemplate->end_date)) {
            return Redirect::to($link->original_url);
        }

        // Resolve exact next step URL (handles non-contiguous step_number cleanly)
        $nextStepModel = $orderedSteps->first(fn ($s) => (int) $s->step_number > $stepNumber);
        $nextStepUrl = $nextStepModel
            ? route('link.ad_step', [
                'link' => $code,
                'stepNumber' => $nextStepModel->step_number,
                'campaignTemplateId' => $campaignTemplate->id,
            ], false)
            : route('link.complete', ['link' => $code], false);

        $adsData = $adStepToDisplay->campaignTemplateAds->filter(function ($ad) {
            return $ad->ad_type !== AdType::Popup;
        });

        // === POPUP & POP-UNDER SELECTION LOGIC ===
        $popupsToShow = [];
        $stepAllowsAdminPopup = (bool) ($adStepToDisplay->show_popup || $adStepToDisplay->show_linked_popup);
        $stepAllowsUserPopup = (bool) (($adStepToDisplay->show_linked_popup ?? true) || $adStepToDisplay->show_popup);

        if ($stepAllowsAdminPopup) {
            $jsPopupAds = $adStepToDisplay->campaignTemplateAds
                ->where('ad_type', AdType::Popup)
                ->filter(fn ($ad) => !empty($ad->ad_data['js_code']));

            foreach ($jsPopupAds as $jsPopupAd) {
                $popupsToShow[] = [
                    'type' => 'js',
                    'code' => $jsPopupAd->ad_data['js_code'],
                    'id' => $jsPopupAd->id,
                ];
            }
        }

        $adminPopupUrl = null;
        $userPopupUrl = null;
        $userPopupCampaignId = null;

        if ($stepAllowsAdminPopup) {
            $adminPopupAd = $adStepToDisplay->campaignTemplateAds
                ->where('ad_type', AdType::Popup)
                ->filter(fn ($ad) => !empty($ad->ad_data['url']))
                ->first();

            if ($adminPopupAd) {
                $adminPopupUrl = $adminPopupAd->ad_data['url'];
            }
        }

        if ($stepAllowsUserPopup && setting('popup_user_campaigns_enabled', true)) {
            $popupVisitorInfo = VisitorDetectionService::detect($request);
            $linkOwnerHasTelegramBonus = (bool) ($link->user?->telegram_bonus_enabled ?? false);

            $matchingCampaigns = AdCampaign::where('campaign_type', 'user')
                ->where('approval_status', 'approved')
                ->where('payment_status', 'paid')
                ->where('is_active', true)
                ->get()
                ->filter(function (AdCampaign $campaign) use ($popupVisitorInfo, $now) {
                    if (!$campaign->canServeNow($now)) {
                        return false;
                    }
                    $rules = is_array($campaign->targeting_rules) ? $campaign->targeting_rules : (array) ($campaign->targeting_rules ?? []);
                    if (empty($rules['popup_url']) && empty($rules['url'])) {
                        return false;
                    }
                    return VisitorDetectionService::matchesRules($popupVisitorInfo, $rules);
                });

            $userPopupCampaign = null;
            if ($matchingCampaigns->isNotEmpty()) {
                if ($linkOwnerHasTelegramBonus) {
                    $telegramPool = $matchingCampaigns->where('is_telegram_promotion', true);
                    $userPopupCampaign = $telegramPool->isNotEmpty() ? $telegramPool->random() : $matchingCampaigns->random();
                } else {
                    $standardPool = $matchingCampaigns->where('is_telegram_promotion', false);
                    $userPopupCampaign = $standardPool->isNotEmpty() ? $standardPool->random() : $matchingCampaigns->random();
                }
            }

            if ($userPopupCampaign && $userPopupCampaign->popup_url) {
                $userPopupUrl = $userPopupCampaign->popup_url;
                $userPopupCampaignId = $userPopupCampaign->id;
            }
        }

        $selectedUrlPopup = null;
        if ($adminPopupUrl && $userPopupUrl) {
            $adminWeight = (int) setting('popup_admin_weight', 70);
            $selectedUrlPopup = (mt_rand(1, 100) <= $adminWeight)
                ? ['url' => $adminPopupUrl, 'source' => 'admin', 'campaign_id' => null]
                : ['url' => $userPopupUrl, 'source' => 'user', 'campaign_id' => $userPopupCampaignId];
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

            if (($selectedUrlPopup['source'] ?? null) === 'user' && !empty($selectedUrlPopup['campaign_id'])) {
                $impKey = "popup_imp_{$code}_{$stepNumber}_{$selectedUrlPopup['campaign_id']}";
                if (!session()->has($impKey)) {
                    session()->put($impKey, true);
                    AdCampaign::where('id', $selectedUrlPopup['campaign_id'])->increment('total_impressions');
                }
            }
        }

        $userPopupAd = null;
        foreach ($popupsToShow as $popup) {
            if ($popup['type'] === 'url') {
                $userPopupAd = [
                    'id' => $popup['campaign_id'] ?? 0,
                    'ad_type' => AdType::Popup,
                    'ad_data' => [
                        'url' => $popup['url'],
                        'source' => $popup['source'] ?? 'admin',
                    ],
                ];
                break;
            }
        }

        $viewName = 'ad_banner_page';
        if (setting('content_themes_enabled', true)) {
            $detectionService = app(ContentDetectionService::class);
            $detectedCategory = $detectionService->detectAndPersist($link);

            $themeViewMap = [
                'adult'    => setting('content_theme_adult_enabled', true)    ? 'link_themes.adult'    : null,
                'gaming'   => setting('content_theme_gaming_enabled', true)   ? 'link_themes.gaming'   : null,
                'download' => setting('content_theme_download_enabled', true) ? 'link_themes.download' : null,
                'video'    => setting('content_theme_video_enabled', true)    ? 'link_themes.video'    : null,
            ];

            $viewName = ($themeViewMap[$detectedCategory] ?? null) ?? 'ad_banner_page';
        }

        $thirdPartyAdCodes = setting("thirdparty_ads_step_{$stepNumber}", []);
        if (is_string($thirdPartyAdCodes)) {
            $thirdPartyAdCodes = json_decode($thirdPartyAdCodes, true) ?? [];
        }

        $shortlinkBlogPost = null;
        if (
            filter_var(setting('blog_enabled', true), FILTER_VALIDATE_BOOLEAN)
            && filter_var(setting('blog_on_shortlink_page', false), FILTER_VALIDATE_BOOLEAN)
            && Schema::hasTable('blog_posts')
        ) {
            $shortlinkBlogPost = BlogPost::published()->where('locale', 'en')->inRandomOrder()->first()
                ?? BlogPost::published()->inRandomOrder()->first();
        }

        $isFirstStep = ((int) $stepNumber === $firstStepNum);

        return view($viewName, [
            'link' => $link,
            'campaignOrTemplate' => $campaignTemplate,
            'adStep' => $adStepToDisplay,
            'stepNumber' => $stepNumber,
            'firstStepNum' => $firstStepNum,
            'isFirstStep' => $isFirstStep,
            'nextStepUrl' => $nextStepUrl,
            'originalUrl' => $link->original_url,
            'adsData' => $adsData,
            'userPopupAd' => $userPopupAd,
            'popupsToShow' => $popupsToShow,
            'thirdPartyAdCodes' => $thirdPartyAdCodes,
            'shortlinkBlogPost' => $shortlinkBlogPost,
            'isFromTemplate' => true,
        ]);
    }

    /**
     * Track clicks on self-serve pop-unders and admin banner slots.
     */
    public function trackAdClick(Request $request, string $adType, int $adId)
    {
        if (!in_array($adType, ['banner', 'popup', 'html', 'third_party'], true)) {
            return response()->json(['success' => false, 'message' => 'Invalid ad type.'], 422);
        }

        $clientIp = $this->getClientIp($request);

        $userCampaignId = (int) ($request->query('userPopupCampaignId') ?: $request->input('userPopupCampaignId') ?: 0);
        if ($adType === 'popup' && ($userCampaignId > 0 || $request->query('source') === 'user')) {
            $targetCampaignId = $userCampaignId > 0 ? $userCampaignId : $adId;
            $popupCampaign = AdCampaign::where('campaign_type', 'user')->find($targetCampaignId);

            if ($popupCampaign) {
                $dedupKey = "ad_popup_click:{$popupCampaign->id}:{$clientIp}";
                if (Cache::add($dedupKey, 1, now()->addHour())) {
                    $popupCampaign->recordClick();
                }

                return response()->json(['success' => true, 'message' => 'User popup click tracked.']);
            }
        }

        $ad = CampaignTemplateAd::find($adId);
        if ($ad) {
            $dedupKey = "tpl_ad_click:{$ad->id}:{$clientIp}";
            if (Cache::add($dedupKey, 1, now()->addHour())) {
                try {
                    CampaignTemplateAd::where('id', $ad->id)->increment('clicks');
                } catch (\Throwable $e) {
                    // Column optional before migration
                }
            }
            return response()->json(['success' => true, 'message' => 'Template ad click tracked.']);
        }

        return response()->json(['success' => true, 'message' => 'No matching ad record required tracking.']);
    }

    protected function resolveCampaignTemplate(Link $link, array $visitorInfo): ?CampaignTemplate
    {
        $selected = $link->campaignTemplate;
        if ($selected && $selected->is_active && VisitorDetectionService::matchesTargeting($visitorInfo, $selected)) {
            return $selected;
        }

        $activeTemplates = Cache::remember('active_campaign_templates_pool', 60, function () {
            return CampaignTemplate::where('is_active', true)->get();
        });

        if ($activeTemplates->isEmpty()) {
            return null;
        }

        $matching = $activeTemplates->filter(fn ($tpl) => VisitorDetectionService::matchesTargeting($visitorInfo, $tpl));
        if ($matching->isNotEmpty()) {
            return $matching->random();
        }

        return ($selected && $selected->is_active) ? $selected : $activeTemplates->random();
    }

    protected function generateUniqueShortCode(): string
    {
        return Link::generateUniqueCode();
    }

    protected function isAliasReservedOrTaken(string $alias): bool
    {
        if (Link::isReservedCode($alias)) {
            return true;
        }

        $customReserved = array_filter(array_map('trim', explode(',', strtolower((string) setting('reserved_aliases', '')))));
        if (in_array(strtolower($alias), $customReserved, true)) {
            return true;
        }

        return Link::where('code', $alias)->exists();
    }

    private function getClientIp(Request $request): string
    {
        return (string) ($request->ip() ?: '127.0.0.1');
    }
}
