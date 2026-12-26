<?php

namespace App\Http\Controllers;

use App\Models\CpmRate;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SeoLandingController extends Controller
{
    protected function resolveSiteName(): string
    {
        return setting('site_name') ?: (config('app.name') && config('app.name') !== 'Laravel' ? config('app.name') : 'MRShort');
    }

    public function cpmCalculator()
    {
        $rates = $this->getLiveCountryRates();
        $siteName = $this->resolveSiteName();
        $refRate = (float) setting('referral_commission_rate', 15);
        $minWithdraw = (float) setting('min_withdrawal_amount', 5);

        return view('seo.cpm-calculator', compact('rates', 'siteName', 'refRate', 'minWithdraw'));
    }

    public function alternativesIndex()
    {
        $competitors = $this->getCompetitors();
        $comp = $competitors['ouo-io'];
        $rates = array_slice($this->getLiveCountryRates(), 0, 8);
        $siteName = $this->resolveSiteName();
        $refRate = (float) setting('referral_commission_rate', 15);
        $minWithdraw = (float) setting('min_withdrawal_amount', 5);
        $allCompetitors = $competitors;
        $isIndex = true;

        return view('seo.comparison', compact('comp', 'rates', 'siteName', 'refRate', 'minWithdraw', 'allCompetitors', 'isIndex'));
    }

    public function comparison(string $competitor)
    {
        $competitors = $this->getCompetitors();
        $aliases = [
            'shrinkme' => 'shrinkme-io',
            'ouo' => 'ouo-io',
            'exe' => 'exe-io',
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
        $canonicalUrl = route('seo.comparison', $resolvedSlug);

        return view('seo.comparison', compact('comp', 'rates', 'siteName', 'refRate', 'minWithdraw', 'allCompetitors', 'canonicalUrl'));
    }

    public function monetizeIndex()
    {
        $channels = $this->getChannels();
        $data = $channels['telegram'];
        $rates = array_slice($this->getLiveCountryRates(), 0, 6);
        $siteName = $this->resolveSiteName();
        $allChannels = $channels;
        $isIndex = true;

        return view('seo.monetize', compact('data', 'rates', 'siteName', 'allChannels', 'isIndex'));
    }

    public function monetize(string $channel)
    {
        $channels = $this->getChannels();
        $resolvedChannel = strtolower($channel);
        abort_unless(isset($channels[$resolvedChannel]), 404);

        $data = $channels[$resolvedChannel];
        $rates = array_slice($this->getLiveCountryRates(), 0, 6);
        $siteName = $this->resolveSiteName();
        $allChannels = $channels;

        return view('seo.monetize', compact('data', 'rates', 'siteName', 'allChannels'));
    }

    protected function getCompetitors(): array
    {
        return [
            'ouo-io' => [
                'name' => 'Ouo.io',
                'slug' => 'ouo-io',
                'tagline' => 'Higher Tier-1 CPMs, transparent per-click tracking, and modern creator bonuses.',
                'competitor_min_payout' => '$5.00 (Bi-monthly schedule)',
                'competitor_ref' => '20% (aggregate only)',
                'competitor_bonuses' => 'None (no VIP, no Telegram bonus)',
                'competitor_tools' => 'Basic quick link & mass shrinker',
                'competitor_payouts' => 'PayPal, Payoneer, Payeer',
                'key_advantage' => 'Unlike legacy shorteners that pay on fixed bi-monthly dates without per-click referral auditing, MRShort gives publishers on-demand payout requests, real-time per-click referral ledger tracking, VIP CPM boosts, and a verified +10% Telegram traffic bonus.',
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
            'linkvertise' => [
                'name' => 'Linkvertise',
                'slug' => 'linkvertise',
                'tagline' => 'Zero forced software installs, fast visitor flow, and straightforward USD CPM rates.',
                'competitor_min_payout' => '$10.00',
                'competitor_ref' => '5%',
                'competitor_bonuses' => 'Dynamic RPM (opaque calculation)',
                'competitor_tools' => 'Full script & search portal',
                'competitor_payouts' => 'PayPal, Bank Transfer',
                'key_advantage' => 'MRShort never pushes invasive installer offers that hurt your audience trust. You see exact per-country CPM rates upfront, earn higher referral commissions, and unlock instant VIP CPM multipliers as your traffic grows.',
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
}
