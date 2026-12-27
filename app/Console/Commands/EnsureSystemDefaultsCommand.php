<?php

namespace App\Console\Commands;

use App\Models\CampaignTemplate;
use App\Models\Competition;
use App\Models\Country;
use App\Models\CpmRate;
use App\Models\CpmTier;
use App\Models\DailyChallengePool;
use App\Models\DailySpinPrize;
use App\Models\Domain;
use App\Models\GamificationGoal;
use App\Models\GamificationReward;
use App\Models\LinkSuggestion;
use App\Models\MysteryBox;
use App\Models\Page;
use App\Models\Season;
use App\Models\SiteSetting;
use App\Models\StreakMilestone;
use App\Models\VipLevel;
use Database\Seeders\CompetitionSeeder;
use Database\Seeders\CountrySeeder;
use Database\Seeders\CpmRateSeeder;
use Database\Seeders\CpmTierSeeder;
use Database\Seeders\DailyChallengesSeeder;
use Database\Seeders\DailySpinSeeder;
use Database\Seeders\DefaultCampaignTemplateSeeder;
use Database\Seeders\DomainSeeder;
use Database\Seeders\GamificationSeeder;
use Database\Seeders\LinkSuggestionSeeder;
use Database\Seeders\MysteryBoxSeeder;
use Database\Seeders\SeasonSeeder;
use Database\Seeders\StreakSeeder;
use Database\Seeders\VipLevelSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class EnsureSystemDefaultsCommand extends Command
{
    protected $signature = 'app:ensure-defaults';

    protected $description = 'Idempotently populate missing baseline records (settings, default ad template, domains, VIP levels, gamification) without overwriting existing production data.';

    protected function runSeeder(string $seederClass): void
    {
        $seeder = app($seederClass);
        if (method_exists($seeder, 'setCommand')) {
            $seeder->setCommand($this);
        }
        $seeder->run();
    }

    public function handle(): int
    {
        $this->ensureSiteSettings();

        if (Schema::hasTable('countries') && Country::count() <= 1) {
            $this->runSeeder(CountrySeeder::class);
        }
        if (Schema::hasTable('cpm_tiers') && CpmTier::count() === 0) {
            $this->runSeeder(CpmTierSeeder::class);
        }
        if (Schema::hasTable('cpm_rates') && CpmRate::count() <= 1) {
            $this->runSeeder(CpmRateSeeder::class);
        }
        if (Schema::hasTable('campaign_templates') && CampaignTemplate::count() === 0) {
            $this->runSeeder(DefaultCampaignTemplateSeeder::class);
            $this->info('Seeded default campaign template.');
        }
        if (Schema::hasTable('domains') && Domain::count() === 0) {
            $this->runSeeder(DomainSeeder::class);
            $this->info('Seeded default domain.');
        }
        if (Schema::hasTable('vip_levels') && VipLevel::count() === 0) {
            $this->runSeeder(VipLevelSeeder::class);
            $this->info('Seeded VIP levels.');
        }
        if (Schema::hasTable('daily_spin_prizes') && DailySpinPrize::count() === 0) {
            $this->runSeeder(DailySpinSeeder::class);
            $this->info('Seeded daily spin prizes.');
        }
        if (Schema::hasTable('mystery_boxes') && MysteryBox::count() === 0) {
            $this->runSeeder(MysteryBoxSeeder::class);
            $this->info('Seeded mystery boxes.');
        }
        if (Schema::hasTable('seasons') && Season::count() === 0) {
            $this->runSeeder(SeasonSeeder::class);
            $this->info('Seeded default Battle Pass season.');
        }
        if (Schema::hasTable('competitions') && Competition::count() === 0) {
            $this->runSeeder(CompetitionSeeder::class);
            $this->info('Seeded weekly competitions.');
        }
        if (Schema::hasTable('daily_challenge_pool') && DailyChallengePool::count() === 0) {
            $this->runSeeder(DailyChallengesSeeder::class);
            $this->info('Seeded daily challenge pool.');
        }
        if (Schema::hasTable('streak_milestones') && StreakMilestone::count() === 0) {
            $this->runSeeder(StreakSeeder::class);
            $this->info('Seeded streak milestones.');
        }
        if (
            Schema::hasTable('gamification_rewards')
            && Schema::hasTable('gamification_goals')
            && (GamificationReward::count() === 0 || GamificationGoal::count() === 0)
        ) {
            $this->runSeeder(GamificationSeeder::class);
            $this->info('Seeded gamification rewards and goals.');
        }
        if (Schema::hasTable('gamification_settings')) {
            \App\Models\GamificationSetting::firstOrCreate(
                ['setting_key' => 'points_to_currency_rate'],
                [
                    'setting_value' => '0.0001',
                    'description' => 'USD value per 1 gamification point (0.0001 = 10,000 points per $1.00)',
                ]
            );
        }
        if (Schema::hasTable('blog_categories')) {
            $categories = [
                ['name' => 'Monetization Guides', 'slug' => 'monetization-guides', 'description' => 'Strategies to maximize short link CPM and publisher revenue.', 'is_active' => true, 'order' => 1],
                ['name' => 'Traffic & SEO', 'slug' => 'traffic-and-seo', 'description' => 'Organic traffic growth, Telegram channels, and SEO case studies.', 'is_active' => true, 'order' => 2],
                ['name' => 'Platform Updates', 'slug' => 'platform-updates', 'description' => 'New MRShort tools, payout methods, and advertiser features.', 'is_active' => true, 'order' => 3],
            ];
            foreach ($categories as $cat) {
                \App\Models\BlogCategory::firstOrCreate(['slug' => $cat['slug']], $cat);
            }
        }
        if (Schema::hasTable('blog_posts')) {
            $hasLocaleCol = Schema::hasColumn('blog_posts', 'locale');

            // Deduplicate identical (locale, title) AI blog posts and preserve 301 redirects for deleted duplicate slugs
            $dupeQuery = \Illuminate\Support\Facades\DB::table('blog_posts');
            if ($hasLocaleCol) {
                $dupes = $dupeQuery
                    ->select(
                        \Illuminate\Support\Facades\DB::raw("COALESCE(NULLIF(locale, ''), 'en') as norm_locale"),
                        'title',
                        \Illuminate\Support\Facades\DB::raw('MIN(id) as keep_id'),
                        \Illuminate\Support\Facades\DB::raw('COUNT(*) as cnt')
                    )
                    ->groupBy(\Illuminate\Support\Facades\DB::raw("COALESCE(NULLIF(locale, ''), 'en')"), 'title')
                    ->havingRaw('COUNT(*) > 1')
                    ->get();
            } else {
                $dupes = $dupeQuery
                    ->select('title', \Illuminate\Support\Facades\DB::raw('MIN(id) as keep_id'), \Illuminate\Support\Facades\DB::raw('COUNT(*) as cnt'))
                    ->groupBy('title')
                    ->havingRaw('COUNT(*) > 1')
                    ->get();
            }

            foreach ($dupes as $d) {
                $keptPost = \App\Models\BlogPost::find($d->keep_id);
                $dupRowsQuery = \App\Models\BlogPost::where('title', $d->title)->where('id', '!=', $d->keep_id);
                if ($hasLocaleCol && isset($d->norm_locale)) {
                    if ($d->norm_locale === 'en') {
                        $dupRowsQuery->where(fn ($q) => $q->where('locale', 'en')->orWhereNull('locale')->orWhere('locale', ''));
                    } else {
                        $dupRowsQuery->where('locale', $d->norm_locale);
                    }
                }

                $dupPosts = $dupRowsQuery->get(['id', 'slug', 'locale']);
                foreach ($dupPosts as $dupPost) {
                    if ($keptPost && $dupPost->slug !== $keptPost->slug && Schema::hasTable('seo_redirects')) {
                        $loc = strtolower(trim((string) ($dupPost->locale ?: 'en')));
                        $prefix = ($loc !== '' && $loc !== 'en') ? "/{$loc}" : '';
                        \App\Models\SeoRedirect::updateOrCreate(
                            ['from_path' => "{$prefix}/blog/{$dupPost->slug}"],
                            [
                                'to_url' => "{$prefix}/blog/{$keptPost->slug}",
                                'status_code' => 301,
                                'is_active' => true,
                                'notes' => 'Tekilleştirilen mükerrer blog yazısı 301 yönlendirmesi',
                            ]
                        );
                    }
                    $dupPost->delete();
                }
            }

            // Seed 301 redirects for legacy removed WordPress duplicate slugs when the canonical WordPress guide exists
            if (Schema::hasTable('seo_redirects')) {
                $canonicalWpPost = \App\Models\BlogPost::where('slug', 'wordpress-link-monetization-full-page-script-seo')->first();
                if ($canonicalWpPost) {
                    $legacyWpSlugs = [
                        'wordpress-link-monetization-without-seo-damage',
                        'wordpress-link-monetization-seo-full-page-script',
                        'wordpress-link-monetization-seo-guide',
                    ];
                    foreach ($legacyWpSlugs as $legacySlug) {
                        if (!\App\Models\BlogPost::where('slug', $legacySlug)->exists()) {
                            \App\Models\SeoRedirect::updateOrCreate(
                                ['from_path' => '/blog/' . $legacySlug],
                                [
                                    'to_url' => '/blog/' . $canonicalWpPost->slug,
                                    'status_code' => 301,
                                    'is_active' => true,
                                    'notes' => 'Eski mükerrer WordPress blog yazısı 301 yönlendirmesi',
                                ]
                            );
                        }
                    }
                }
            }

            // Backfill missing faq_json & topic_key on existing published blog posts
            $hasFaqCol = Schema::hasColumn('blog_posts', 'faq_json');
            $hasTopicKeyCol = Schema::hasColumn('blog_posts', 'topic_key');
            if ($hasFaqCol || $hasTopicKeyCol) {
                $qualitySvc = app(\App\Services\Seo\SeoContentQualityService::class);
                $clusterSvc = app(\App\Services\Seo\SeoTopicClusterService::class);
                $pool = app(\App\Services\Seo\SeoBlogAutopilotService::class)->topicPool();
                $knownSlugTopicMap = [
                    'monetize-telegram-channel-links' => 'monetize-telegram-channel-links',
                    'highest-paying-url-shortener-cpm-rates-country' => 'highest-paying-url-shortener-cpm-rates',
                    'youtube-description-link-monetization-without-adsense' => 'youtube-description-link-monetization',
                    'wordpress-link-monetization-full-page-script-seo' => 'wordpress-link-monetization-seo-safe',
                ];

                \App\Models\BlogPost::query()->get()->each(function (\App\Models\BlogPost $post) use ($hasFaqCol, $hasTopicKeyCol, $qualitySvc, $clusterSvc, $pool, $knownSlugTopicMap): void {
                    $updates = [];

                    if ($hasFaqCol && empty($post->faq_json)) {
                        $extracted = $qualitySvc->extractFaqsFromHtml((string) $post->content);
                        if (!empty($extracted)) {
                            $updates['faq_json'] = $extracted;
                        }
                    }

                    if ($hasTopicKeyCol && empty($post->topic_key)) {
                        $matchedKey = $knownSlugTopicMap[$post->slug] ?? null;
                        if ($matchedKey === null) {
                            foreach ($pool as $item) {
                                if ($clusterSvc->isNearDuplicateTopic((string) $post->title, (string) ($post->focus_keyword ?? ''), [[
                                    'title' => $item['topic'],
                                    'focus_keyword' => $item['keyword'],
                                ]])) {
                                    $matchedKey = $item['topic_key'];
                                    break;
                                }
                            }
                        }
                        $updates['topic_key'] = $matchedKey ?: \Illuminate\Support\Str::limit(\Illuminate\Support\Str::slug((string) ($post->slug ?: $post->title)), 180, '');
                    }

                    if (!empty($updates)) {
                        $post->update($updates);
                    }
                });
            }
        }

        // Resolve legacy shortlink.redirect 404 noise rows (e.g. /abc123 crawled from old DMCA placeholder)
        if (Schema::hasTable('seo_404_logs')) {
            \App\Models\Seo404Log::where('is_resolved', false)
                ->get(['id', 'path', 'is_resolved'])
                ->each(function (\App\Models\Seo404Log $log): void {
                    $trimmed = trim((string) parse_url((string) $log->path, PHP_URL_PATH), '/');
                    if ($trimmed !== '' && !str_contains($trimmed, '/') && preg_match('/^[A-Za-z0-9_-]{2,32}$/', $trimmed) && !\App\Models\Link::isReservedCode($trimmed)) {
                        try {
                            $matched = \Illuminate\Support\Facades\Route::getRoutes()->match(\Illuminate\Http\Request::create('/' . $trimmed, 'GET'));
                            if ($matched->getName() === 'shortlink.redirect') {
                                $log->update(['is_resolved' => true]);
                            }
                        } catch (\Throwable) {
                            // Keep unresolved if not matched by shortlink.redirect
                        }
                    }
                });
            \Illuminate\Support\Facades\Cache::forget('admin_nav_unresolved_404');
        }

        // Seed/upgrade built-in BlogVisualAsset records & existing blog_posts from legacy .svg to real .png screenshots
        if (Schema::hasTable('blog_visual_assets')) {
            app(\App\Services\Seo\SeoBlogAutopilotService::class)->ensureDefaultVisualAssets();

            $legacyMap = [
                '/images/blog-assets/mrshort-homepage.svg' => '/images/blog-assets/mrshort-homepage.png',
                '/images/blog-assets/mrshort-dashboard.svg' => '/images/blog-assets/mrshort-dashboard.png',
                '/images/blog-assets/mrshort-payout-rates.svg' => '/images/blog-assets/mrshort-payout-rates.png',
                '/images/blog-assets/mrshort-tools.svg' => '/images/blog-assets/mrshort-tools.png',
                '/images/blog-assets/mrshort-gamification.svg' => '/images/blog-assets/mrshort-gamification.png',
            ];

            foreach ($legacyMap as $svgPath => $pngPath) {
                if (!file_exists(public_path(ltrim($pngPath, '/')))) {
                    continue;
                }

                \App\Models\BlogVisualAsset::where('image_path', $svgPath)->update(['image_path' => $pngPath]);

                if (Schema::hasTable('blog_posts')) {
                    \App\Models\BlogPost::where('featured_image', $svgPath)
                        ->orWhere('featured_image', ltrim($svgPath, '/'))
                        ->update(['featured_image' => $pngPath]);

                    \App\Models\BlogPost::where('content', 'like', '%' . $svgPath . '%')
                        ->get(['id', 'content'])
                        ->each(function (\App\Models\BlogPost $post) use ($svgPath, $pngPath): void {
                            $updated = str_replace($svgPath, $pngPath, (string) $post->content);
                            if ($updated !== $post->content) {
                                $post->update(['content' => $updated]);
                            }
                        });
                }
            }
        }

        if (Schema::hasTable('link_suggestions') && LinkSuggestion::count() === 0) {
            $this->runSeeder(LinkSuggestionSeeder::class);
            $this->info('Seeded link suggestions.');
        }
        if (Schema::hasTable('pages') && Page::count() === 0) {
            Page::firstOrCreate(['slug' => 'about'], [
                'title' => 'About MrShort',
                'content' => '<p>MrShort is a global link management and publisher monetization network delivering industry-leading CPM payouts, real-time analytics, and self-serve pop-under advertising.</p>',
            ]);
        }

        SiteSetting::clearCache();
        \App\Services\Seo\SeoSitemapService::forgetCaches();
        $this->info('System baseline defaults verified.');

        return self::SUCCESS;
    }

    protected function ensureSiteSettings(): void
    {
        if (!Schema::hasTable('site_settings')) {
            return;
        }

        $defaults = [
            ['group' => 'general', 'key' => 'site_name', 'value' => 'MRShort', 'type' => 'string', 'label' => 'Site Name', 'order' => 1],
            ['group' => 'general', 'key' => 'timezone', 'value' => 'UTC', 'type' => 'string', 'label' => 'Timezone', 'order' => 2],
            ['group' => 'general', 'key' => 'maintenance_mode', 'value' => '0', 'type' => 'boolean', 'label' => 'Maintenance Mode', 'order' => 3],
            ['group' => 'general', 'key' => 'display_homepage_stats', 'value' => '1', 'type' => 'boolean', 'label' => 'Homepage Stats', 'order' => 5],
            ['group' => 'general', 'key' => 'display_cookie_notification', 'value' => '1', 'type' => 'boolean', 'label' => 'Cookie Notification', 'order' => 9],
            ['group' => 'seo', 'key' => 'seo_meta_title', 'value' => 'MRShort - Highest Paying URL Shortener', 'type' => 'string', 'label' => 'Meta Title', 'order' => 1],
            ['group' => 'seo', 'key' => 'seo_description', 'value' => 'Shorten your links and earn money with every click. Best CPM rates worldwide with instant crypto & bank payouts.', 'type' => 'textarea', 'label' => 'Meta Description', 'order' => 3],
            ['group' => 'seo', 'key' => 'seo_autopilot_enabled', 'value' => '1', 'type' => 'boolean', 'label' => 'Autonomous Blog Enabled', 'order' => 4],
            ['group' => 'links', 'key' => 'link_code_length', 'value' => '6', 'type' => 'number', 'label' => 'Code Length', 'order' => 1],
            ['group' => 'links', 'key' => 'alias_min_length', 'value' => '4', 'type' => 'number', 'label' => 'Min Alias Length', 'order' => 2],
            ['group' => 'links', 'key' => 'alias_max_length', 'value' => '16', 'type' => 'number', 'label' => 'Max Alias Length', 'order' => 3],
            ['group' => 'links', 'key' => 'mass_shrinker_limit', 'value' => '20', 'type' => 'number', 'label' => 'Mass Shrinker Limit', 'order' => 4],
            ['group' => 'earnings', 'key' => 'default_cpm_rate', 'value' => '1.50', 'type' => 'number', 'label' => 'Default CPM', 'order' => 1],
            ['group' => 'earnings', 'key' => 'enable_referrals', 'value' => '1', 'type' => 'boolean', 'label' => 'Referral System', 'order' => 2],
            ['group' => 'earnings', 'key' => 'referral_commission_rate', 'value' => '15', 'type' => 'number', 'label' => 'Referral Commission (%)', 'order' => 3],
            ['group' => 'earnings', 'key' => 'paid_views_per_day', 'value' => '1', 'type' => 'number', 'label' => 'Paid Views Per Day', 'order' => 4],
            ['group' => 'users', 'key' => 'close_registration', 'value' => '0', 'type' => 'boolean', 'label' => 'Close Registration', 'order' => 1],
            ['group' => 'users', 'key' => 'email_account_activation', 'value' => '0', 'type' => 'boolean', 'label' => 'Email Verification', 'order' => 2],
            ['group' => 'users', 'key' => 'signup_bonus', 'value' => '0', 'type' => 'number', 'label' => 'Signup Bonus', 'order' => 3],
            ['group' => 'captcha', 'key' => 'captcha_enabled', 'value' => '0', 'type' => 'boolean', 'label' => 'Captcha Enabled', 'order' => 1],
            ['group' => 'captcha', 'key' => 'captcha_provider', 'value' => 'turnstile', 'type' => 'select', 'label' => 'Provider', 'order' => 2],
            ['group' => 'captcha', 'key' => 'captcha_on_shortlink', 'value' => '1', 'type' => 'boolean', 'label' => 'Shortlink Captcha', 'order' => 3],
            ['group' => 'blog', 'key' => 'blog_enabled', 'value' => '1', 'type' => 'boolean', 'label' => 'Blog Enabled', 'order' => 1],
            ['group' => 'blog', 'key' => 'blog_posts_per_page', 'value' => '10', 'type' => 'number', 'label' => 'Posts Per Page', 'order' => 2],
            ['group' => 'withdraw', 'key' => 'withdrawals_enabled', 'value' => '1', 'type' => 'boolean', 'label' => 'Withdrawals Enabled', 'order' => 1],
            ['group' => 'withdraw', 'key' => 'min_withdrawal_amount', 'value' => '5', 'type' => 'number', 'label' => 'Minimum Withdrawal', 'order' => 2],
            ['group' => 'advertising', 'key' => 'popup_user_campaigns_enabled', 'value' => '1', 'type' => 'boolean', 'label' => 'Enable User Pop-under Campaigns', 'order' => 1],
            ['group' => 'advertising', 'key' => 'popup_admin_weight', 'value' => '70', 'type' => 'number', 'label' => 'Admin Popup Weight (%)', 'order' => 2],
            ['group' => 'advertising', 'key' => 'content_themes_enabled', 'value' => '1', 'type' => 'boolean', 'label' => 'Enable Content Themes', 'order' => 3],
            ['group' => 'advertising', 'key' => 'adblock_detection_enabled', 'value' => '1', 'type' => 'boolean', 'label' => 'Enable AdBlock Detection', 'order' => 4],
            ['group' => 'general', 'key' => 'favicon_url', 'value' => '/favicon.svg', 'type' => 'string', 'label' => 'Favicon URL', 'order' => 10],
        ];

        foreach ($defaults as $item) {
            SiteSetting::firstOrCreate(['key' => $item['key']], $item);
        }
    }
}
