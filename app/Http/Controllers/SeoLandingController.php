<?php

namespace App\Http\Controllers;

use App\Models\CpmRate;
use App\Models\WithdrawalRequest;
use App\Services\Seo\SeoLocaleService;
use App\Services\Seo\SeoSchemaBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class SeoLandingController extends Controller
{
    public function __construct(
        protected SeoLocaleService $localeService,
        protected SeoSchemaBuilder $schemaBuilder
    ) {}

    protected function resolveSiteName(): string
    {
        return $this->schemaBuilder->siteName();
    }

    /**
     * 301-redirect /en and /en/{any} to canonical root URLs (closure-free for route:cache).
     */
    public function redirectDefaultLocale(Request $request): RedirectResponse
    {
        $any = ltrim((string) $request->route('any', ''), '/');
        $targetPath = $any === '' ? '/' : '/' . $any;
        $query = $request->getQueryString();
        if ($query !== null && $query !== '') {
            $targetPath .= '?' . $query;
        }

        return redirect()->to($targetPath, 301);
    }

    public function cpmCalculator(): View
    {
        $rates = $this->getLiveCountryRates();
        $siteName = $this->resolveSiteName();
        $refRate = (float) setting('referral_commission_rate', 15);
        $minWithdraw = (float) setting('min_withdrawal_amount', 5);
        $canonicalUrl = $this->localeService->localizedUrl('seo.cpm-calculator');
        $homeUrl = $this->localeService->localizedUrl('home');

        $schemas = [
            $this->schemaBuilder->webApplication([
                'name' => $siteName . ' CPM Earnings Calculator',
                'url' => $canonicalUrl,
            ]),
            $this->schemaBuilder->breadcrumb([
                ['name' => 'Home', 'url' => $homeUrl],
                ['name' => __('seo.nav.cpm_calculator'), 'url' => $canonicalUrl],
            ]),
        ];

        return view('seo.cpm-calculator', compact(
            'rates',
            'siteName',
            'refRate',
            'minWithdraw',
            'canonicalUrl',
            'schemas'
        ));
    }

    public function faq(): View
    {
        $siteName = $this->resolveSiteName();
        $minWithdraw = (float) setting('min_withdrawal_amount', 5);
        $refRate = (float) setting('referral_commission_rate', 15);
        $canonicalUrl = $this->localeService->localizedUrl('seo.faq');
        $homeUrl = $this->localeService->localizedUrl('home');

        $translatedItems = __('seo.faq.items');
        $faqs = is_array($translatedItems) ? array_values($translatedItems) : [];

        $supplementalFaqs = [
            [
                'category' => 'Tools & API',
                'q' => 'Can I set custom aliases, passwords, or expiration dates on shortened links?',
                'a' => 'Yes. From your publisher dashboard or API, you can customize short aliases, protect links with a password, set automatic expiration dates, and run our async Dead Link Checker to catch broken destination URLs.',
            ],
            [
                'category' => 'Counting & CPM',
                'q' => 'Why are VPN, proxy, and bot clicks filtered out?',
                'a' => 'Automated bots, proxy farms, and paid-to-click exchanges degrade advertiser ROI and lower publisher CPMs. Filtering invalid traffic keeps advertiser demand strong so real human clicks earn higher payouts.',
            ],
            [
                'category' => 'Payouts & Proof',
                'q' => 'How easy is it to migrate links from Ouo.io, ShrinkMe.io, Exe.io, or Adf.ly?',
                'a' => 'Migration takes under five minutes. Replace your old Full-Page Script or swap your Quick API base URL to MRShort while keeping your existing Telegram bots, WordPress posts, or download pages intact.',
            ],
        ];

        $existingQuestions = array_map(fn ($item) => strtolower(trim((string) ($item['q'] ?? ''))), $faqs);
        foreach ($supplementalFaqs as $extra) {
            if (count($faqs) >= 15) {
                break;
            }
            if (!in_array(strtolower(trim($extra['q'])), $existingQuestions, true)) {
                $faqs[] = $extra;
            }
        }

        $schemas = [
            $this->schemaBuilder->breadcrumb([
                ['name' => 'Home', 'url' => $homeUrl],
                ['name' => __('seo.nav.faq'), 'url' => $canonicalUrl],
            ]),
            $this->schemaBuilder->faqPage($faqs, $canonicalUrl, $this->localeService->currentLocale()),
        ];

        return view('seo.faq', compact(
            'faqs',
            'siteName',
            'minWithdraw',
            'refRate',
            'canonicalUrl',
            'schemas'
        ));
    }

    public function paymentProof(): View
    {
        $siteName = $this->resolveSiteName();
        $minWithdraw = (float) setting('min_withdrawal_amount', 5);
        $canonicalUrl = $this->localeService->localizedUrl('seo.payment-proof');
        $homeUrl = $this->localeService->localizedUrl('home');

        $withdrawals = collect();
        $totalPaidCount = 0;

        if (Schema::hasTable('withdrawal_requests')) {
            $totalPaidCount = WithdrawalRequest::where('status', 'paid')->count();
            $withdrawals = WithdrawalRequest::query()
                ->where('status', 'paid')
                ->with('user:id,name,email')
                ->latest('updated_at')
                ->take(25)
                ->get()
                ->map(function (WithdrawalRequest $item) {
                    $rawIdentity = (string) ($item->user?->name ?: ($item->user?->email ? explode('@', $item->user->email)[0] : '') ?: ('pub' . $item->user_id));

                    return [
                        'id' => $item->id,
                        'masked_user' => $this->maskPublisherIdentity($rawIdentity, (int) $item->id),
                        'method' => $this->formatPaymentMethod((string) $item->payment_method),
                        'amount' => (float) $item->amount,
                        'date' => ($item->updated_at ?? $item->created_at ?? now())->format('M d, Y'),
                        'iso_date' => ($item->updated_at ?? $item->created_at ?? now())->toDateString(),
                    ];
                });
        }

        $payoutRails = [
            [
                'name' => 'Crypto (USDT TRC20 / ERC20 / BTC)',
                'icon' => 'currency_bitcoin',
                'min' => '$' . number_format($minWithdraw, 2),
                'fee' => '0% Platform Fee',
                'sla' => 'Instant – 24 Hours',
                'note' => 'Preferred by global Telegram, Discord, and file-sharing publishers.',
            ],
            [
                'name' => 'PayPal',
                'icon' => 'payments',
                'min' => '$' . number_format($minWithdraw, 2),
                'fee' => '0% Platform Fee',
                'sla' => 'Within 24 Hours',
                'note' => 'Direct USD payout to verified creator PayPal accounts.',
            ],
            [
                'name' => 'Bank Transfer (SEPA / SWIFT / Wire)',
                'icon' => 'account_balance',
                'min' => '$' . number_format(max($minWithdraw, 20), 2),
                'fee' => '0% Platform Fee',
                'sla' => '1 – 2 Business Days',
                'note' => 'Ideal for high-volume WordPress sites and media agencies.',
            ],
            [
                'name' => 'Papara',
                'icon' => 'account_balance_wallet',
                'min' => '$' . number_format($minWithdraw, 2),
                'fee' => '0% Platform Fee',
                'sla' => 'Within 24 Hours',
                'note' => 'Fast local settlement for Turkish publishers.',
            ],
        ];

        $schemas = [
            $this->schemaBuilder->breadcrumb([
                ['name' => 'Home', 'url' => $homeUrl],
                ['name' => __('seo.nav.payment_proof'), 'url' => $canonicalUrl],
            ]),
            $this->schemaBuilder->service([
                'name' => $siteName . ' Publisher Payouts & Payment Proof',
                'url' => $canonicalUrl,
            ]),
        ];

        return view('seo.payment-proof', compact(
            'siteName',
            'minWithdraw',
            'withdrawals',
            'totalPaidCount',
            'payoutRails',
            'canonicalUrl',
            'schemas'
        ));
    }

    public function advertisingRates(): View
    {
        $siteName = $this->resolveSiteName();
        $canonicalUrl = $this->localeService->localizedUrl('seo.advertising-rates');
        $homeUrl = $this->localeService->localizedUrl('home');
        $rates = $this->getLiveAdvertiserRates();

        $adFormats = [
            [
                'name' => 'Pop-Under Traffic',
                'icon' => 'open_in_new',
                'min_cpm' => '$1.20+',
                'desc' => 'High-intent full-tab landing page impressions delivered cleanly behind the active window with configurable per-user frequency caps.',
            ],
            [
                'name' => 'Interstitial Showcase',
                'icon' => 'aspect_ratio',
                'min_cpm' => '$1.80+',
                'desc' => 'Dedicated transition view with high attention and clear brand messaging across desktop and mobile audiences.',
            ],
            [
                'name' => 'Responsive Display Banners',
                'icon' => 'ad_units',
                'min_cpm' => '$0.80+',
                'desc' => 'Lightweight 728x90 and 300x250 banner placements positioned cleanly around verified shortlink transition steps.',
            ],
        ];

        $targetingOptions = [
            ['title' => 'Country & Tier Geo-Targeting', 'desc' => 'Bid selectively across 200+ countries including Tier-1 (US, UK, CA, AU, DE) or high-volume emerging markets.'],
            ['title' => 'Device & OS Filtering', 'desc' => 'Target Desktop, Mobile, or Tablet users and filter by iOS, Android, Windows, or macOS.'],
            ['title' => 'Turnstile & Anti-Bot Protection', 'desc' => 'Every click passes Cloudflare Turnstile verification and IP reputation filtering before counting toward campaign spend.'],
            ['title' => 'Self-Serve Budget & Frequency Caps', 'desc' => 'Launch, pause, and optimize campaigns in real time with daily budget caps and 24-hour unique visitor controls.'],
        ];

        $schemas = [
            $this->schemaBuilder->breadcrumb([
                ['name' => 'Home', 'url' => $homeUrl],
                ['name' => __('seo.nav.advertising_rates'), 'url' => $canonicalUrl],
            ]),
            $this->schemaBuilder->service([
                'name' => $siteName . ' Self-Serve Advertising Network',
                'url' => $canonicalUrl,
                'description' => 'Geo-targeted Pop-Under, Interstitial, and Banner advertising traffic with anti-bot filtering.',
            ]),
        ];

        return view('seo.advertising-rates', compact(
            'siteName',
            'rates',
            'adFormats',
            'targetingOptions',
            'canonicalUrl',
            'schemas'
        ));
    }

    public function alternativesIndex(): View
    {
        $competitors = $this->getCompetitors();
        $comp = $competitors['ouo-io'];
        $rates = array_slice($this->getLiveCountryRates(), 0, 8);
        $siteName = $this->resolveSiteName();
        $refRate = (float) setting('referral_commission_rate', 15);
        $minWithdraw = (float) setting('min_withdrawal_amount', 5);
        $allCompetitors = $competitors;
        $isIndex = true;
        $canonicalUrl = $this->localeService->localizedUrl('seo.alternatives.index');
        $schemas = $this->buildComparisonSchemas($siteName, $comp, $minWithdraw, $canonicalUrl, true);

        return view('seo.comparison', compact(
            'comp',
            'rates',
            'siteName',
            'refRate',
            'minWithdraw',
            'allCompetitors',
            'isIndex',
            'canonicalUrl',
            'schemas'
        ));
    }

    public function comparison(Request $request): View
    {
        $competitor = (string) $request->route('competitor', '');
        $competitors = $this->getCompetitors();
        $aliases = [
            'shrinkme' => 'shrinkme-io',
            'ouo' => 'ouo-io',
            'exe' => 'exe-io',
            'cuty' => 'cuty-io',
            'adfly' => 'adf-ly',
        ];

        $resolvedSlug = $aliases[strtolower($competitor)] ?? strtolower($competitor);
        abort_unless(isset($competitors[$resolvedSlug]), 404);

        $comp = $competitors[$resolvedSlug];
        $rates = array_slice($this->getLiveCountryRates(), 0, 8);
        $siteName = $this->resolveSiteName();
        $refRate = (float) setting('referral_commission_rate', 15);
        $minWithdraw = (float) setting('min_withdrawal_amount', 5);
        $allCompetitors = $competitors;
        $canonicalUrl = $this->localeService->localizedUrl('seo.comparison', ['competitor' => $resolvedSlug]);
        $schemas = $this->buildComparisonSchemas($siteName, $comp, $minWithdraw, $canonicalUrl, false);

        return view('seo.comparison', compact(
            'comp',
            'rates',
            'siteName',
            'refRate',
            'minWithdraw',
            'allCompetitors',
            'canonicalUrl',
            'schemas'
        ));
    }

    public function monetizeIndex(): View
    {
        $channels = $this->getChannels();
        $data = $channels['telegram'];
        $rates = array_slice($this->getLiveCountryRates(), 0, 6);
        $siteName = $this->resolveSiteName();
        $allChannels = $channels;
        $isIndex = true;
        $canonicalUrl = $this->localeService->localizedUrl('seo.monetize.index');
        $schemas = $this->buildMonetizeSchemas($siteName, $data, $canonicalUrl, true);

        return view('seo.monetize', compact(
            'data',
            'rates',
            'siteName',
            'allChannels',
            'isIndex',
            'canonicalUrl',
            'schemas'
        ));
    }

    public function monetize(Request $request): View
    {
        $channel = (string) $request->route('channel', '');
        $channels = $this->getChannels();
        $resolvedChannel = strtolower($channel);
        abort_unless(isset($channels[$resolvedChannel]), 404);

        $data = $channels[$resolvedChannel];
        $rates = array_slice($this->getLiveCountryRates(), 0, 6);
        $siteName = $this->resolveSiteName();
        $allChannels = $channels;
        $canonicalUrl = $this->localeService->localizedUrl('seo.monetize', ['channel' => $resolvedChannel]);
        $schemas = $this->buildMonetizeSchemas($siteName, $data, $canonicalUrl, false);

        return view('seo.monetize', compact(
            'data',
            'rates',
            'siteName',
            'allChannels',
            'canonicalUrl',
            'schemas'
        ));
    }

    protected function buildComparisonSchemas(string $siteName, array $comp, float $minWithdraw, string $canonicalUrl, bool $isIndex): array
    {
        $homeUrl = $this->localeService->localizedUrl('home');
        $hubUrl = $this->localeService->localizedUrl('seo.alternatives.index');
        $faqs = [
            [
                'q' => $isIndex
                    ? "Why are publishers switching to {$siteName} in 2026?"
                    : "Why switch from {$comp['name']} to {$siteName}?",
                'a' => $comp['key_advantage'],
            ],
            [
                'q' => "What is the minimum withdrawal on {$siteName}?",
                'a' => 'You can request a fast, on-demand payout once your balance reaches $' . number_format($minWithdraw, 2) . ' via PayPal, Crypto (USDT/BTC), Bank Transfer, or Papara with 0% platform fee.',
            ],
            [
                'q' => "How quickly can I migrate my existing links to {$siteName}?",
                'a' => 'You can migrate in minutes using our Full Page Script, WordPress plugin, Mass Shortener, or AdLinkFly-compatible Quick API without manually editing old posts.',
            ],
        ];

        $crumbs = [
            ['name' => 'Home', 'url' => $homeUrl],
            ['name' => __('seo.nav.alternatives'), 'url' => $hubUrl],
        ];
        if (!$isIndex) {
            $crumbs[] = ['name' => $siteName . ' vs ' . $comp['name'], 'url' => $canonicalUrl];
        }

        return [
            $this->schemaBuilder->breadcrumb($crumbs),
            $this->schemaBuilder->faqPage($faqs, $canonicalUrl, $this->localeService->currentLocale()),
        ];
    }

    protected function buildMonetizeSchemas(string $siteName, array $data, string $canonicalUrl, bool $isIndex): array
    {
        $homeUrl = $this->localeService->localizedUrl('home');
        $hubUrl = $this->localeService->localizedUrl('seo.monetize.index');

        $crumbs = [
            ['name' => 'Home', 'url' => $homeUrl],
            ['name' => __('seo.nav.monetize'), 'url' => $hubUrl],
        ];
        if (!$isIndex) {
            $crumbs[] = ['name' => $data['title'], 'url' => $canonicalUrl];
        }

        return [
            $this->schemaBuilder->breadcrumb($crumbs),
            $this->schemaBuilder->faqPage($data['faqs'], $canonicalUrl, $this->localeService->currentLocale()),
        ];
    }

    protected function maskPublisherIdentity(string $raw, int $seed): string
    {
        $clean = preg_replace('/[^A-Za-z0-9]/', '', $raw) ?: ('pub' . $seed);
        $len = strlen($clean);
        if ($len <= 2) {
            return substr($clean, 0, 1) . '***' . ($seed % 100);
        }

        return strtolower(substr($clean, 0, 2)) . '***' . strtolower(substr($clean, -2));
    }

    protected function formatPaymentMethod(string $method): string
    {
        $normalized = strtolower(trim($method));

        return match ($normalized) {
            'usdt', 'crypto', 'usdt_trc20', 'usdt_erc20' => 'Crypto (USDT)',
            'paypal' => 'PayPal',
            'bank', 'bank_transfer', 'wire' => 'Bank Transfer',
            'papara' => 'Papara',
            default => $method !== '' ? ucwords(str_replace(['_', '-'], ' ', $method)) : 'USDT',
        };
    }

    protected function getCompetitors(): array
    {
        return [
            'ouo-io' => [
                'name' => 'Ouo.io',
                'slug' => 'ouo-io',
                'tagline' => 'Higher Tier-1 CPMs, on-demand payouts, transparent per-click tracking, and modern creator bonuses.',
                'competitor_min_payout' => '$5.00 (Bi-monthly Net-15 schedule)',
                'competitor_ref' => '20% (aggregate only)',
                'competitor_bonuses' => 'None (no VIP, no Telegram bonus)',
                'competitor_tools' => 'Basic quick link & mass shrinker',
                'competitor_payouts' => 'PayPal, Payoneer, Payeer',
                'key_advantage' => 'Unlike legacy shorteners that pay on fixed bi-monthly dates without per-click referral auditing, MRShort gives publishers on-demand 24h payout requests, real-time per-click referral ledger tracking, VIP CPM boosts (+20%), and a verified +10% Telegram traffic bonus.',
            ],
            'shrinkme-io' => [
                'name' => 'ShrinkMe.io',
                'slug' => 'shrinkme-io',
                'tagline' => 'Cleaner visitor experience, lower bounce rates, and gamified recurring earnings.',
                'competitor_min_payout' => '$5.00',
                'competitor_ref' => '20%',
                'competitor_bonuses' => 'Sign-up bonus only',
                'competitor_tools' => 'API, Full Page Script',
                'competitor_payouts' => 'PayPal, Payeer, Crypto, AirTM',
                'key_advantage' => 'MRShort pairs competitive country-level CPM rates with content-aware interstitial themes (Gaming, Download, Video), an async Dead Link Checker, WordPress plugin integration, and recurring VIP/Streak/Spin rewards that boost effective CPM every month.',
            ],
            'exe-io' => [
                'name' => 'Exe.io',
                'slug' => 'exe-io',
                'tagline' => 'Built for creators who want reliable counting, Telegram +10% boosts, and deep analytics.',
                'competitor_min_payout' => '$3.00–$5.00',
                'competitor_ref' => '10%–15%',
                'competitor_bonuses' => 'No gamification or VIP tiers',
                'competitor_tools' => 'Standard API & mass shortener',
                'competitor_payouts' => 'PayPal, Bitcoin, Payeer',
                'key_advantage' => 'With granular click-by-click earnings attribution, automated bot protection, weekly publisher competitions, and dedicated WordPress + Telegram monetization workflows, MRShort turns casual clicks into predictable monthly revenue.',
            ],
            'cuty-io' => [
                'name' => 'Cuty.io',
                'slug' => 'cuty-io',
                'tagline' => 'Transparent public payment proof, Desktop & Mobile CPM parity, and stackable +30% creator bonuses.',
                'competitor_min_payout' => '$3.00–$5.00',
                'competitor_ref' => '10%–15%',
                'competitor_bonuses' => 'No VIP multiplier or Telegram bonus',
                'competitor_tools' => 'Basic API & link mass shrinker',
                'competitor_payouts' => 'Crypto, PayPal, Payeer',
                'key_advantage' => 'MRShort matches fast creator onboarding while adding +20% monthly VIP CPM tiers, +10% verified Telegram traffic bonuses, a full Dead Link Checker, and self-serve advertiser demand that keeps Tier-1 and Tier-2 CPMs stable year-round.',
            ],
            'shrinkearn' => [
                'name' => 'ShrinkEarn',
                'slug' => 'shrinkearn',
                'tagline' => 'Faster transition steps, higher mobile completion rates, and built-in creator retention.',
                'competitor_min_payout' => '$5.00',
                'competitor_ref' => '25%',
                'competitor_bonuses' => 'No Telegram bonus or gamification',
                'competitor_tools' => 'Quick link, Mass shrinker, API',
                'competitor_payouts' => 'PayPal, Payeer, Crypto, Bank',
                'key_advantage' => 'Beyond base CPMs, MRShort increases your actual revenue per 1,000 impressions with fast mobile WebView interstitials (critical for Telegram, Discord, and TikTok traffic), stackable +30% VIP + Telegram bonuses, and weekly leaderboard cash prizes.',
            ],
            'linkvertise' => [
                'name' => 'Linkvertise',
                'slug' => 'linkvertise',
                'tagline' => 'Zero forced software installs, fast visitor flow, and straightforward USD CPM rates.',
                'competitor_min_payout' => '$10.00',
                'competitor_ref' => '5%',
                'competitor_bonuses' => 'Dynamic RPM (opaque calculation)',
                'competitor_tools' => 'Full script & search portal',
                'competitor_payouts' => 'PayPal, Bank Transfer',
                'key_advantage' => 'MRShort never pushes invasive installer offers that hurt your audience trust. You see exact per-country CPM rates upfront, withdraw starting at $5.00 instead of $10.00, earn 15% referral commissions, and unlock instant VIP CPM multipliers.',
            ],
            'adf-ly' => [
                'name' => 'Adf.ly',
                'slug' => 'adf-ly',
                'tagline' => 'The modern 2026 replacement for retired Adf.ly links with instant script migration.',
                'competitor_min_payout' => '$5.00 (Discontinued / merged)',
                'competitor_ref' => '20% (Legacy)',
                'competitor_bonuses' => 'Discontinued',
                'competitor_tools' => 'Legacy full-page script',
                'competitor_payouts' => 'PayPal only (Legacy)',
                'key_advantage' => 'Migrating old Adf.ly websites or download archives takes under 5 minutes with MRShort\'s Full Page Script and Quick API — bringing instant Crypto (USDT/BTC), PayPal, Bank, and Papara payouts plus +30% stackable VIP & Telegram bonuses.',
            ],
        ];
    }

    protected function getChannels(): array
    {
        return [
            'telegram' => [
                'slug' => 'telegram',
                'badge' => 'TELEGRAM +10% BONUS',
                'title' => 'Monetize Your Telegram Channel & Group Links',
                'subtitle' => 'Unlock an automatic +10% verified Telegram traffic CPM boost on top of our highest country payout rates.',
                'highlights' => [
                    ['title' => '+10% Verified Telegram Bonus', 'desc' => 'Connect and verify your Telegram traffic directly inside your MRShort dashboard to stack an extra 10% on every valid click.'],
                    ['title' => 'Mobile-First Fast Ad Flow', 'desc' => 'Over 85% of Telegram traffic is mobile. Our lightweight interstitial steps load fast inside Telegram\'s in-app browser to keep completion rates high.'],
                    ['title' => 'Quick API for Telegram Bots', 'desc' => 'Connect any AdLinkFly-compatible Telegram link-shortener bot using your API token in seconds.'],
                ],
                'steps' => [
                    'Create your free MRShort publisher account in under 30 seconds.',
                    'Enable the Telegram Traffic Bonus in your dashboard and share links in your channel or group.',
                    'Track country-by-country CPM, VIP bonus multipliers, and daily revenue in real time.',
                    'Withdraw anytime via Crypto (USDT/BTC), PayPal, Bank Transfer, or Papara.',
                ],
                'faqs' => [
                    ['q' => 'How does the +10% Telegram Traffic Bonus work?', 'a' => 'Once you enable Telegram Bonus in your user dashboard and send organic Telegram traffic, our verification job validates your traffic source and applies an automatic +10% multiplier on your click earnings.'],
                    ['q' => 'Does MRShort work inside Telegram\'s built-in browser?', 'a' => 'Yes. Our redirect and ad-step pages are optimized for Telegram\'s iOS and Android WebView so visitors complete steps smoothly without broken redirects.'],
                    ['q' => 'Can I stack VIP bonuses with the Telegram bonus?', 'a' => 'Yes! Both your monthly VIP tier CPM boost and your +10% Telegram traffic bonus stack on every valid click record.'],
                ],
            ],
            'youtube' => [
                'slug' => 'youtube',
                'badge' => 'YOUTUBE CREATORS',
                'title' => 'Monetize YouTube Description & Pinned Comment Links',
                'subtitle' => 'Turn tutorials, presets, mods, software resources, and pinned comments into a second revenue stream beyond AdSense.',
                'highlights' => [
                    ['title' => 'Earn Even Without YouTube Partner Program', 'desc' => 'Start monetizing download links, project files, templates, and resources from your very first video — zero subscriber threshold required.'],
                    ['title' => 'Content-Aware Themes (Gaming, Download, Video)', 'desc' => 'Match your interstitial experience to your video niche so viewers stay engaged and click through cleanly.'],
                    ['title' => 'Async Dead Link Checker', 'desc' => 'Scan hundreds of old video description links automatically in the background so broken destination URLs never waste your clicks.'],
                ],
                'steps' => [
                    'Shorten your resource, preset, mod, or template URLs using Quick Shortener or Mass Shortener.',
                    'Place your clean short links in your YouTube video description and pinned comment.',
                    'Monitor which videos and countries deliver the highest CPM inside Reports & Analytics.',
                    'Grow faster with Weekly Competitions, Daily Spin rewards, and lifetime referral commissions.',
                ],
                'faqs' => [
                    ['q' => 'Is using a link shortener in YouTube descriptions allowed?', 'a' => 'Yes, as long as your destination link follows YouTube Community Guidelines (no malware, phishing, or misleading downloads). We also run automated URL safety checks.'],
                    ['q' => 'How much can a gaming or tutorial YouTube channel earn?', 'a' => 'Earnings depend on viewer geography and click-through rate. Use our live CPM Calculator to estimate monthly earnings based on US, UK, EU, or global audiences.'],
                    ['q' => 'What happens if one of my old download links dies?', 'a' => 'Use the built-in Dead Link Checker in your MRShort dashboard to scan all your links asynchronously and update broken targets immediately.'],
                ],
            ],
            'wordpress' => [
                'slug' => 'wordpress',
                'badge' => 'WORDPRESS & BLOGGERS',
                'title' => 'Automate Link Monetization on WordPress Sites',
                'subtitle' => 'Monetize outbound links automatically across every post with our dedicated WordPress integration, Full Page Script, and REST API.',
                'highlights' => [
                    ['title' => 'Dedicated WordPress Plugin & API', 'desc' => 'Connect your WordPress site with your API token to monetize outbound download or resource links without manual editing.'],
                    ['title' => 'Full Page Script (Zero Maintenance)', 'desc' => 'Drop one lightweight JavaScript snippet into your header/footer to automatically convert selected outbound domains into earning short links.'],
                    ['title' => 'Domain Whitelist & Blacklist Control', 'desc' => 'Choose exactly which outbound links to monetize while keeping internal SEO links completely untouched.'],
                ],
                'steps' => [
                    'Sign up on MRShort and generate your personal API token under User Tools.',
                    'Install the MRShort WordPress plugin or paste the Full Page Script snippet.',
                    'Configure which outbound domains should be monetized (keep internal links clean for SEO).',
                    'Watch passive daily earnings accumulate automatically across all existing and new articles.',
                ],
                'faqs' => [
                    ['q' => 'Will Full Page Script hurt my WordPress site SEO?', 'a' => 'No — when configured to target only external/outbound download domains, your internal navigation and SEO links remain completely untouched.'],
                    ['q' => 'Does MRShort provide a REST API for custom sites?', 'a' => 'Yes! Every registered user can issue Sanctum API tokens and shorten links programmatically via POST /api/shorten or GET /api.'],
                    ['q' => 'Can I exclude specific domains from monetization?', 'a' => 'Yes, Full Page Script lets you specify include or exclude domain lists so only the links you choose are monetized.'],
                ],
            ],
            'discord' => [
                'slug' => 'discord',
                'badge' => 'DISCORD COMMUNITIES',
                'title' => 'Monetize Discord Server Resource, Mod & Community Links',
                'subtitle' => 'Reward active server owners and bot builders sharing software tools, game mods, configs, and study packs across Discord channels.',
                'highlights' => [
                    ['title' => 'Bot-Ready REST & Quick API', 'desc' => 'Integrate automatic link shortening directly into custom Discord bots using a single GET or POST API request.'],
                    ['title' => 'Safe & Clean Link Previews', 'desc' => 'Automated phishing and malware checks protect your Discord members while keeping server trust high.'],
                    ['title' => 'Custom Aliases & Password Locks', 'desc' => 'Create readable branded links or lock VIP member drops behind optional link passwords.'],
                ],
                'steps' => [
                    'Create your MRShort publisher account and copy your API key from Dashboard → Tools.',
                    'Shorten shared community downloads manually or wire your Discord bot to our Quick API.',
                    'Post organized resource links in your #downloads, #mods, or #resources channels.',
                    'Cash out via USDT, PayPal, Bank Transfer, or Papara starting at $5.00.',
                ],
                'faqs' => [
                    ['q' => 'Can a Discord bot shorten links automatically via MRShort?', 'a' => 'Yes. Any Discord.js or Discord.py bot can call GET /api?api=TOKEN&url=... or POST /api/shorten to generate monetized links in milliseconds.'],
                    ['q' => 'Are Discord mobile users counted at full CPM?', 'a' => 'Yes, MRShort pays full Desktop and Mobile parity rates whether members click from Discord Desktop, iOS, or Android.'],
                    ['q' => 'Can I password-protect exclusive server files?', 'a' => 'Yes, you can assign a password or expiration timestamp to any shortened link from your dashboard.'],
                ],
            ],
            'whatsapp' => [
                'slug' => 'whatsapp',
                'badge' => 'WHATSAPP CHANNELS & GROUPS',
                'title' => 'Monetize WhatsApp Channels, Communities & Status Links',
                'subtitle' => 'Convert mobile-first WhatsApp Channel updates, study groups, and broadcast alerts into reliable daily USD earnings.',
                'highlights' => [
                    ['title' => 'Ultra-Lightweight Mobile Pages', 'desc' => 'Designed for fast loading over 4G/5G mobile connections so WhatsApp visitors complete links without dropping off.'],
                    ['title' => 'Device-Parity Mobile CPM', 'desc' => 'Since nearly 100% of WhatsApp clicks originate on smartphones, equal Desktop & Mobile CPM protects your margins.'],
                    ['title' => 'Quick Bookmarklet & Mobile Web UI', 'desc' => 'Shorten and copy links from any phone browser in seconds without installing heavy apps.'],
                ],
                'steps' => [
                    'Register a free MRShort account and open the Quick Shortener on mobile or desktop.',
                    'Paste your guide, coupon, APK, or PDF resource URL and generate a short link.',
                    'Share the link inside your WhatsApp Channel, Community, or Status updates.',
                    'Track country clicks and withdraw on-demand once your balance hits $5.00.',
                ],
                'faqs' => [
                    ['q' => 'Does WhatsApp block or break MRShort links?', 'a' => 'No. Clean HTTPS shortlinks work reliably across WhatsApp Channels, Groups, and direct chats globally.'],
                    ['q' => 'Do WhatsApp mobile visitors earn the same CPM as desktop?', 'a' => 'Yes, MRShort provides Desktop and Mobile CPM parity across all supported countries.'],
                    ['q' => 'What payout methods work best for international WhatsApp creators?', 'a' => 'USDT (TRC20/ERC20), PayPal, Bank Transfer, and Papara are all available with 0% platform fees.'],
                ],
            ],
            'tiktok' => [
                'slug' => 'tiktok',
                'badge' => 'TIKTOK BIO & CREATORS',
                'title' => 'Monetize TikTok Bio Links, Tutorials & CapCut Presets',
                'subtitle' => 'Turn viral short-form views into measurable USD payouts by monetizing the templates, LUTs, prompts, and resources in your TikTok bio.',
                'highlights' => [
                    ['title' => 'Built for In-App Mobile Browsers', 'desc' => 'TikTok’s built-in browser handles our streamlined transition flow smoothly with zero pop-up confusion.'],
                    ['title' => 'Tier-1 Audience Upside', 'desc' => 'Viral TikTok clips reaching US, UK, Canada, and EU viewers trigger our highest Tier-1 CPM rates plus VIP bonuses.'],
                    ['title' => 'Link Analytics by Country & Device', 'desc' => 'See which viral video spikes brought the highest-paying clicks in real time.'],
                ],
                'steps' => [
                    'Shorten your preset pack, Notion template, or tutorial resource link on MRShort.',
                    'Add the link to your TikTok bio or link-in-bio hub page.',
                    'Mention the resource in your video hook and pinned comment to maximize CTR.',
                    'Combine VIP tier boosts with Weekly Competition prizes to multiply monthly payouts.',
                ],
                'faqs' => [
                    ['q' => 'Can I put an MRShort link inside my link-in-bio page?', 'a' => 'Yes! Many TikTok creators link their bio hub to individual monetized MRShort download or preset links.'],
                    ['q' => 'How much do US and UK TikTok clicks pay?', 'a' => 'US, UK, CA, AU, and DE traffic receives our top Tier-1 CPM rates, further boostable up to +20% with VIP tiers.'],
                    ['q' => 'Is there a minimum follower count required?', 'a' => 'No. Any creator can start monetizing TikTok resource links immediately after signing up.'],
                ],
            ],
            'file-sharing' => [
                'slug' => 'file-sharing',
                'badge' => 'FILE-SHARING & ARCHIVES',
                'title' => 'Monetize File-Sharing, ROM, Texture & Software Mirrors',
                'subtitle' => 'Add reliable monetization in front of Google Drive, Mega, MediaFire, GitHub Releases, and self-hosted download mirrors.',
                'highlights' => [
                    ['title' => 'Mass Shortener & Full-Page Script', 'desc' => 'Convert dozens of mirror URLs at once or auto-monetize outbound file-host domains across your entire download portal.'],
                    ['title' => 'Async Dead Link Checker', 'desc' => 'Automatically scan mirror links in the background so expired Mega or Drive files are caught before visitors complain.'],
                    ['title' => 'Download-Themed Interstitials', 'desc' => 'Content-aware download themes blend naturally into software, archive, and mod portals for higher conversion rates.'],
                ],
                'steps' => [
                    'Upload your files to your preferred cloud host (Drive, Mega, MediaFire, or S3).',
                    'Batch-shorten up to 20 URLs at once via Mass Shortener or connect Full-Page Script.',
                    'Run Dead Link Checker periodically to verify all mirrors remain active.',
                    'Withdraw earnings on-demand via USDT, PayPal, Bank Transfer, or Papara.',
                ],
                'faqs' => [
                    ['q' => 'Can I monetize multiple mirror links (Mega, Drive, MediaFire) at once?', 'a' => 'Yes, use the Mass Shortener in your dashboard or configure Full-Page Script to auto-monetize outbound file-host domains.'],
                    ['q' => 'Does MRShort host the files itself?', 'a' => 'MRShort monetizes your existing cloud or CDN download URLs so you keep full control over file storage and bandwidth.'],
                    ['q' => 'Are malware or phishing downloads allowed?', 'a' => 'No. All destination URLs are screened for malware and phishing, and copyright holders have access to our dedicated DMCA portal.'],
                ],
            ],
        ];
    }

    protected function getLiveCountryRates(): array
    {
        return Cache::remember('seo_live_country_cpm_rates', 600, function () {
            if (!Schema::hasTable('cpm_rates') || !Schema::hasTable('countries')) {
                return [
                    ['name' => 'United States', 'iso_code' => 'US', 'rate' => 8.50],
                    ['name' => 'United Kingdom', 'iso_code' => 'GB', 'rate' => 7.20],
                    ['name' => 'Canada', 'iso_code' => 'CA', 'rate' => 6.80],
                    ['name' => 'Australia', 'iso_code' => 'AU', 'rate' => 6.50],
                    ['name' => 'Germany', 'iso_code' => 'DE', 'rate' => 6.20],
                    ['name' => 'Turkey', 'iso_code' => 'TR', 'rate' => 3.50],
                    ['name' => 'Worldwide / Other', 'iso_code' => 'WW', 'rate' => 1.50],
                ];
            }

            $rows = CpmRate::query()
                ->join('countries', 'cpm_rates.country_id', '=', 'countries.id')
                ->where('cpm_rates.publisher_rate', '>', 0)
                ->orderByDesc('cpm_rates.publisher_rate')
                ->orderBy('countries.name')
                ->limit(40)
                ->get(['countries.name', 'countries.iso_code', 'cpm_rates.publisher_rate'])
                ->map(fn ($r) => [
                    'name' => $r->name,
                    'iso_code' => strtoupper($r->iso_code),
                    'rate' => round((float) $r->publisher_rate, 2),
                ])
                ->toArray();

            return !empty($rows) ? $rows : [
                ['name' => 'United States', 'iso_code' => 'US', 'rate' => 8.50],
                ['name' => 'United Kingdom', 'iso_code' => 'GB', 'rate' => 7.20],
                ['name' => 'Canada', 'iso_code' => 'CA', 'rate' => 6.80],
                ['name' => 'Australia', 'iso_code' => 'AU', 'rate' => 6.50],
                ['name' => 'Germany', 'iso_code' => 'DE', 'rate' => 6.20],
                ['name' => 'Turkey', 'iso_code' => 'TR', 'rate' => 3.50],
            ];
        });
    }

    protected function getLiveAdvertiserRates(): array
    {
        return Cache::remember('seo_live_advertiser_cpm_rates', 600, function () {
            if (!Schema::hasTable('cpm_rates') || !Schema::hasTable('countries')) {
                return [
                    ['name' => 'United States', 'iso_code' => 'US', 'advertiser_rate' => 12.00, 'publisher_rate' => 8.50],
                    ['name' => 'United Kingdom', 'iso_code' => 'GB', 'advertiser_rate' => 10.50, 'publisher_rate' => 7.20],
                    ['name' => 'Canada', 'iso_code' => 'CA', 'advertiser_rate' => 9.80, 'publisher_rate' => 6.80],
                    ['name' => 'Australia', 'iso_code' => 'AU', 'advertiser_rate' => 9.50, 'publisher_rate' => 6.50],
                    ['name' => 'Germany', 'iso_code' => 'DE', 'advertiser_rate' => 9.00, 'publisher_rate' => 6.20],
                    ['name' => 'Turkey', 'iso_code' => 'TR', 'advertiser_rate' => 5.20, 'publisher_rate' => 3.50],
                ];
            }

            $rows = CpmRate::query()
                ->join('countries', 'cpm_rates.country_id', '=', 'countries.id')
                ->where(function ($q) {
                    $q->where('cpm_rates.advertiser_rate', '>', 0)
                        ->orWhere('cpm_rates.publisher_rate', '>', 0);
                })
                ->orderByDesc('cpm_rates.advertiser_rate')
                ->orderByDesc('cpm_rates.publisher_rate')
                ->orderBy('countries.name')
                ->limit(40)
                ->get(['countries.name', 'countries.iso_code', 'cpm_rates.advertiser_rate', 'cpm_rates.publisher_rate'])
                ->map(function ($r) {
                    $pub = (float) ($r->publisher_rate ?? 0);
                    $adv = (float) ($r->advertiser_rate ?? 0);
                    if ($adv <= 0 && $pub > 0) {
                        $adv = round($pub * 1.4, 2);
                    }

                    return [
                        'name' => $r->name,
                        'iso_code' => strtoupper($r->iso_code),
                        'advertiser_rate' => round($adv, 2),
                        'publisher_rate' => round($pub, 2),
                    ];
                })
                ->toArray();

            return !empty($rows) ? $rows : [
                ['name' => 'United States', 'iso_code' => 'US', 'advertiser_rate' => 12.00, 'publisher_rate' => 8.50],
                ['name' => 'United Kingdom', 'iso_code' => 'GB', 'advertiser_rate' => 10.50, 'publisher_rate' => 7.20],
                ['name' => 'Canada', 'iso_code' => 'CA', 'advertiser_rate' => 9.80, 'publisher_rate' => 6.80],
                ['name' => 'Australia', 'iso_code' => 'AU', 'advertiser_rate' => 9.50, 'publisher_rate' => 6.50],
                ['name' => 'Germany', 'iso_code' => 'DE', 'advertiser_rate' => 9.00, 'publisher_rate' => 6.20],
                ['name' => 'Turkey', 'iso_code' => 'TR', 'advertiser_rate' => 5.20, 'publisher_rate' => 3.50],
            ];
        });
    }
}
