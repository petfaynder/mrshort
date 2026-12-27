<?php

namespace App\Services\Seo;

use App\Models\BlogPost;
use Illuminate\Support\Facades\Schema;

class SeoTopicClusterService
{
    public const CLUSTERS = [
        'telegram-monetization' => [
            'label' => 'Telegram Kanal & Grup Gelirleri',
            'en_label' => 'Telegram Monetization & +10% Bonus',
            'pillar_topic_key' => 'ways-to-get-more-paid-views',
            'keywords' => ['telegram', 'channel', 'group', 'bot', 'mini app', 'broadcast'],
            'landing_links' => [
                ['url' => '/monetize/telegram', 'label' => 'Monetize Telegram Links (+10% Bonus)'],
                ['url' => '/cpm-calculator', 'label' => 'Telegram CPM Earnings Calculator'],
                ['url' => '/payout-rates', 'label' => 'Live Country CPM Payout Rates'],
            ],
        ],
        'cpm-payout-optimization' => [
            'label' => 'CPM Oranları & Ödeme Optimizasyonu',
            'en_label' => 'CPM Rates, Tiers & Payout Optimization',
            'pillar_topic_key' => 'how-payout-rates-work',
            'keywords' => ['cpm', 'payout', 'withdrawal', 'usdt', 'crypto', 'paypal', 'papara', 'tier-1', 'tier 1', 'vip', 'streak', 'gamification', 'payment proof', 'minimum'],
            'landing_links' => [
                ['url' => '/payout-rates', 'label' => 'Desktop & Mobile CPM Payout Rates'],
                ['url' => '/payment-proof', 'label' => 'Verified Payment Proof & Payout SLAs'],
                ['url' => '/cpm-calculator', 'label' => 'Interactive CPM Earnings Calculator'],
                ['url' => '/faq', 'label' => 'Publisher Payout & Counting FAQ'],
            ],
        ],
        'competitor-migrations' => [
            'label' => 'Rakip Kısaltıcılardan Geçiş (Alternatives)',
            'en_label' => 'Competitor Comparisons & Migrations',
            'pillar_topic_key' => 'how-to-earn-money-with-short-links',
            'keywords' => ['ouo', 'shrinkme', 'exe.io', 'cuty.io', 'shrinkearn', 'linkvertise', 'adf.ly', 'adfly', 'alternative', 'vs ', 'migrate', 'switch'],
            'landing_links' => [
                ['url' => '/alternatives', 'label' => 'Compare MRShort vs Top URL Shorteners'],
                ['url' => '/alternatives/ouo-io', 'label' => 'MRShort vs Ouo.io'],
                ['url' => '/alternatives/shrinkme-io', 'label' => 'MRShort vs ShrinkMe.io'],
                ['url' => '/alternatives/exe-io', 'label' => 'MRShort vs Exe.io'],
                ['url' => '/alternatives/cuty-io', 'label' => 'MRShort vs Cuty.io'],
            ],
        ],
        'creator-platforms' => [
            'label' => 'YouTube, TikTok, Discord & İçerik Kanalları',
            'en_label' => 'Creator Channels (YouTube, Discord, TikTok, WhatsApp)',
            'pillar_topic_key' => 'choosing-a-payout-method',
            'keywords' => ['youtube', 'discord', 'whatsapp', 'tiktok', 'file sharing', 'file-sharing', 'download', 'mod', 'gaming', 'creator', 'referral'],
            'landing_links' => [
                ['url' => '/monetize', 'label' => 'Creator Monetization Channels Hub'],
                ['url' => '/monetize/youtube', 'label' => 'Monetize YouTube Description Links'],
                ['url' => '/monetize/discord', 'label' => 'Monetize Discord Communities'],
                ['url' => '/monetize/tiktok', 'label' => 'Monetize TikTok Bio Links'],
                ['url' => '/monetize/file-sharing', 'label' => 'Monetize File Sharing Downloads'],
            ],
        ],
        'publisher-automation-api' => [
            'label' => 'Otomasyon, WordPress & REST API Araçları',
            'en_label' => 'Publisher Automation, WordPress & REST API',
            'pillar_topic_key' => 'wordpress-full-page-script-automation',
            'keywords' => ['wordpress', 'full page script', 'rest api', 'api', 'mass shortener', 'bookmarklet', 'dead link', 'automation', 'quick link', 'plugin'],
            'landing_links' => [
                ['url' => '/api-documentation', 'label' => 'MRShort REST API & Quick-Link Docs'],
                ['url' => '/monetize/wordpress', 'label' => 'WordPress Link Monetization Guide'],
                ['url' => '/faq', 'label' => 'Developer & Full-Page Script FAQ'],
            ],
        ],
        'traffic-safety-fraud' => [
            'label' => 'Trafik Kalitesi, Anti-Bot & Reklamveren Ağı',
            'en_label' => 'Traffic Quality, Anti-Fraud & Self-Serve Ads',
            'pillar_topic_key' => 'valid-views-bot-traffic-safety',
            'keywords' => ['bot', 'fraud', 'valid view', 'proxy', 'vpn', 'dmca', 'safety', 'advertiser', 'pop-under', 'ad campaign', 'traffic quality'],
            'landing_links' => [
                ['url' => '/advertising-rates', 'label' => 'Self-Serve Pop-Under Advertising Rates'],
                ['url' => '/faq', 'label' => 'View Counting & Traffic Safety FAQ'],
                ['url' => '/payment-proof', 'label' => 'Verified Publisher Payout Transparency'],
            ],
        ],
    ];

    protected const STOP_WORDS = [
        'the', 'and', 'for', 'with', 'how', 'your', 'you', 'from', 'that', 'this',
        'into', 'best', 'top', 'guide', 'complete', 'using', 'without', 'more',
        'make', 'earn', 'money', 'links', 'link', 'short', 'shortener', 'url',
        'mrshort', '2024', '2025', '2026', '2027', '2028',
        'ile', 'icin', 'veya', 'nasil', 'nedir', 'en', 'iyi', 'rehberi',
    ];

    protected const RELATED_START = '<!--cluster-related-->';
    protected const RELATED_END = '<!--/cluster-related-->';
    protected const PILLAR_START = '<!--cluster-pillar-->';
    protected const PILLAR_END = '<!--/cluster-pillar-->';

    public function clusters(): array
    {
        return self::CLUSTERS;
    }

    public function classifyCluster(string $text): string
    {
        $lower = mb_strtolower($text, 'UTF-8');
        $bestCluster = 'cpm-payout-optimization';
        $bestHits = 0;

        foreach (self::CLUSTERS as $key => $config) {
            $hits = 0;
            foreach ($config['keywords'] as $kw) {
                if (str_contains($lower, $kw)) {
                    $hits++;
                }
            }
            if ($hits > $bestHits) {
                $bestHits = $hits;
                $bestCluster = $key;
            }
        }

        return $bestCluster;
    }

    /**
     * Deterministic near-duplicate topic detection using token-Jaccard + normalized stem overlap.
     *
     * @param  array<int, string|array<string, mixed>|object>  $existingRecords
     */
    public function isNearDuplicateTopic(
        string $candidateTitle,
        string $candidateKeyword,
        array $existingRecords,
        float $threshold = 0.52
    ): bool {
        $normCandTitle = $this->normalizePlain($candidateTitle);
        $normCandKw = $this->normalizePlain($candidateKeyword);

        foreach ($existingRecords as $record) {
            if (is_string($record)) {
                $existingTitle = $record;
                $existingKeyword = '';
            } elseif (is_array($record)) {
                $existingTitle = (string) ($record['title'] ?? $record['topic'] ?? '');
                $existingKeyword = (string) ($record['focus_keyword'] ?? $record['keyword'] ?? '');
            } elseif (is_object($record)) {
                $existingTitle = (string) ($record->title ?? $record->topic ?? '');
                $existingKeyword = (string) ($record->focus_keyword ?? $record->keyword ?? '');
            } else {
                continue;
            }

            // Exact normalized title or focus_keyword equality (checked before stop-word token filtering)
            $normExTitle = $this->normalizePlain($existingTitle);
            $normExKw = $this->normalizePlain($existingKeyword);
            if (($normCandTitle !== '' && $normExTitle !== '' && $normCandTitle === $normExTitle)
                || ($normCandKw !== '' && $normExKw !== '' && $normCandKw === $normExKw)) {
                return true;
            }
        }

        $candTitleTokens = $this->stemTokens($candidateTitle);
        $candKwTokens = $this->stemTokens($candidateKeyword);
        $candCombined = array_values(array_unique(array_merge($candTitleTokens, $candKwTokens)));

        if (empty($candCombined)) {
            return false;
        }

        foreach ($existingRecords as $record) {
            if (is_string($record)) {
                $existingTitle = $record;
                $existingKeyword = '';
            } elseif (is_array($record)) {
                $existingTitle = (string) ($record['title'] ?? $record['topic'] ?? '');
                $existingKeyword = (string) ($record['focus_keyword'] ?? $record['keyword'] ?? '');
            } elseif (is_object($record)) {
                $existingTitle = (string) ($record->title ?? $record->topic ?? '');
                $existingKeyword = (string) ($record->focus_keyword ?? $record->keyword ?? '');
            } else {
                continue;
            }

            $exTitleTokens = $this->stemTokens($existingTitle);
            $exKwTokens = $this->stemTokens($existingKeyword);
            $exCombined = array_values(array_unique(array_merge($exTitleTokens, $exKwTokens)));

            if (empty($exCombined)) {
                continue;
            }

            if ($this->jaccard($candCombined, $exCombined) >= $threshold) {
                return true;
            }

            if (!empty($candTitleTokens) && !empty($exTitleTokens) && $this->jaccard($candTitleTokens, $exTitleTokens) >= $threshold) {
                return true;
            }

            // Subset containment on non-trivial stem sets (e.g. candidate is fully covered inside existing title)
            if (count($candKwTokens) >= 2 && !empty($exCombined)) {
                $overlap = count(array_intersect($candKwTokens, $exCombined));
                if (($overlap / count($candKwTokens)) >= 0.99 && count($exCombined) <= count($candKwTokens) + 3) {
                    return true;
                }
            }
        }

        return false;
    }

    protected function localizedClusterCopy(string $locale, array $cluster): array
    {
        $code = strtolower(trim($locale ?: 'en'));
        $clusterName = $code === 'tr' ? ($cluster['label'] ?? $cluster['en_label']) : ($cluster['en_label'] ?? '');

        return match ($code) {
            'tr' => [
                'explore_more' => $clusterName . ' Konusunda Daha Fazla Rehber',
                'complete_pillar' => 'Kapsamlı Ana Rehber',
                'main_pillar' => 'Ana Rehber',
                'recommended_next' => 'Önerilen Sonraki Adımlar',
            ],
            'es' => [
                'explore_more' => 'Explorar más en ' . $clusterName,
                'complete_pillar' => 'Guía Principal Completa',
                'main_pillar' => 'Guía Principal',
                'recommended_next' => 'Próximos Pasos Recomendados',
            ],
            'pt' => [
                'explore_more' => 'Explorar mais em ' . $clusterName,
                'complete_pillar' => 'Guia Principal Completo',
                'main_pillar' => 'Guia Principal',
                'recommended_next' => 'Próximos Passos Recomendados',
            ],
            'de' => [
                'explore_more' => 'Mehr entdecken in ' . $clusterName,
                'complete_pillar' => 'Vollständiger Hauptleitfaden',
                'main_pillar' => 'Hauptleitfaden',
                'recommended_next' => 'Empfohlene nächste Schritte',
            ],
            'fr' => [
                'explore_more' => 'Explorer plus dans ' . $clusterName,
                'complete_pillar' => 'Guide Pilier Complet',
                'main_pillar' => 'Guide Pilier Principal',
                'recommended_next' => 'Prochaines Étapes Recommandées',
            ],
            'ar' => [
                'explore_more' => 'استكشف المزيد في ' . $clusterName,
                'complete_pillar' => 'الدليل الأساسي الشامل',
                'main_pillar' => 'الدليل الأساسي',
                'recommended_next' => 'الخطوات التالية الموصى بها',
            ],
            'hi' => [
                'explore_more' => $clusterName . ' में और अधिक पढ़ें',
                'complete_pillar' => 'संपूर्ण मुख्य गाइड',
                'main_pillar' => 'मुख्य गाइड',
                'recommended_next' => 'अनुशंसित अगले कदम',
            ],
            default => [
                'explore_more' => 'Explore More in ' . $clusterName,
                'complete_pillar' => 'Complete Pillar Guide',
                'main_pillar' => 'Main Pillar Guide',
                'recommended_next' => 'Recommended Next Steps',
            ],
        };
    }

    protected function localePrefix(?string $locale): string
    {
        $code = strtolower(trim((string) ($locale ?: 'en')));

        return ($code !== '' && $code !== 'en') ? "/{$code}" : '';
    }

    protected function localizedLandingLabel(string $url, string $defaultLabel, string $locale): string
    {
        $code = strtolower(trim($locale ?: 'en'));
        if ($code === '' || $code === 'en') {
            return $defaultLabel;
        }

        if (str_starts_with($url, '/monetize/')) {
            $channel = substr($url, strlen('/monetize/'));
            $key = "entities.channels.{$channel}.title";
            $translated = trans($key, [], $code);
            if (is_string($translated) && $translated !== '' && $translated !== $key) {
                return $translated;
            }
        }

        $keyMap = [
            '/payout-rates' => 'seo.nav.payout_rates',
            '/cpm-calculator' => 'seo.nav.cpm_calculator',
            '/payment-proof' => 'seo.nav.payment_proof',
            '/faq' => 'seo.nav.faq',
            '/advertising-rates' => 'seo.nav.advertising_rates',
            '/api-documentation' => 'seo.nav.api_documentation',
            '/alternatives' => 'seo.alternatives.hub_title',
            '/monetize' => 'seo.monetize.hub_title',
        ];

        if (isset($keyMap[$url])) {
            $translated = trans($keyMap[$url], [], $code);
            if (is_string($translated) && $translated !== '' && $translated !== $keyMap[$url]) {
                return $translated;
            }
        }

        return $defaultLabel;
    }

    /**
     * Weave bidirectional internal links between Pillar and Supporting posts in the same cluster
     * plus core MRShort landing pages.
     */
    public function weaveClusterInternalLinks(BlogPost $post): string
    {
        $html = (string) $post->content;
        if (!Schema::hasTable('blog_posts') || !Schema::hasColumn('blog_posts', 'cluster_key')) {
            return $html;
        }

        $postLocale = strtolower(trim((string) ($post->locale ?: 'en')));
        $prefix = $this->localePrefix($postLocale);
        $clusterKey = $post->cluster_key ?: $this->classifyCluster(($post->focus_keyword ?? '') . ' ' . $post->title);
        $cluster = self::CLUSTERS[$clusterKey] ?? self::CLUSTERS['cpm-payout-optimization'];
        $landingLinks = $cluster['landing_links'] ?? [];
        $copy = $this->localizedClusterCopy($postLocale, $cluster);

        $clusterPosts = BlogPost::published()
            ->where('cluster_key', $clusterKey)
            ->where(function ($q) use ($postLocale) {
                if ($postLocale === 'en') {
                    $q->where('locale', 'en')->orWhereNull('locale')->orWhere('locale', '');
                } else {
                    $q->where('locale', $postLocale);
                }
            })
            ->where('id', '!=', $post->id)
            ->orderByDesc('is_pillar')
            ->orderByDesc('published_at')
            ->limit(10)
            ->get(['id', 'title', 'slug', 'locale', 'is_pillar', 'content']);

        $pillar = $clusterPosts->firstWhere('is_pillar', true);

        if ($post->is_pillar) {
            // Pillar receives a "Related Guides & Tools" section linking to supporting posts + core landing pages
            $items = [];
            foreach ($clusterPosts->take(6) as $support) {
                $items[] = '<li><a href="' . e($prefix . '/blog/' . $support->slug) . '">' . e($support->title) . '</a></li>';
            }
            foreach (array_slice($landingLinks, 0, 3) as $ll) {
                $llLabel = $this->localizedLandingLabel($ll['url'], $ll['label'], $postLocale);
                $items[] = '<li><a href="' . e($prefix . $ll['url']) . '">' . e($llLabel) . '</a></li>';
            }

            if (!empty($items)) {
                $block = self::RELATED_START
                    . '<section class="cluster-related mt-8 p-5 rounded-xl bg-white/5 border border-white/10">'
                    . '<h2>' . e($copy['explore_more']) . '</h2>'
                    . '<ul>' . implode('', $items) . '</ul>'
                    . '</section>'
                    . self::RELATED_END;

                $html = $this->upsertMarkedBlock($html, self::RELATED_START, self::RELATED_END, $block);
            }

            // Ensure supporting posts link back to this pillar
            if ($post->exists && $post->slug) {
                $pillarPath = $prefix . '/blog/' . $post->slug;
                $backBlock = self::PILLAR_START
                    . '<p class="cluster-pillar-link mt-6 p-4 rounded-xl bg-white/5 border border-white/10">'
                    . e($copy['complete_pillar']) . ': <a href="' . e($pillarPath) . '">' . e($post->title) . '</a>'
                    . '</p>'
                    . self::PILLAR_END;

                foreach ($clusterPosts->where('is_pillar', false) as $support) {
                    if (!str_contains((string) $support->content, $pillarPath)) {
                        $nextSupportHtml = $this->upsertMarkedBlock((string) $support->content, self::PILLAR_START, self::PILLAR_END, $backBlock);
                        if ($nextSupportHtml !== $support->content) {
                            $support->update(['content' => $nextSupportHtml]);
                        }
                    }
                }
            }
        } else {
            // Supporting post links back to the cluster's Pillar + 2 core landing pages
            $links = [];
            if ($pillar) {
                $links[] = '<a href="' . e($prefix . '/blog/' . $pillar->slug) . '">' . e($pillar->title) . '</a> (' . e($copy['main_pillar']) . ')';
            }
            foreach (array_slice($landingLinks, 0, 2) as $ll) {
                $llLabel = $this->localizedLandingLabel($ll['url'], $ll['label'], $postLocale);
                $links[] = '<a href="' . e($prefix . $ll['url']) . '">' . e($llLabel) . '</a>';
            }

            if (!empty($links)) {
                $block = self::PILLAR_START
                    . '<div class="cluster-pillar-link mt-8 p-5 rounded-xl bg-white/5 border border-white/10">'
                    . '<p><strong>' . e($copy['recommended_next']) . ':</strong> ' . implode(' &bull; ', $links) . '</p>'
                    . '</div>'
                    . self::PILLAR_END;

                $html = $this->upsertMarkedBlock($html, self::PILLAR_START, self::PILLAR_END, $block);
            }

            // Refresh existing Pillar's related block to include this supporting post
            $supportPath = $prefix . '/blog/' . $post->slug;
            if ($pillar && $post->exists && $post->slug && !str_contains((string) $pillar->content, $supportPath)) {
                $pillarLocale = strtolower(trim((string) ($pillar->locale ?: 'en')));
                $pillarPrefix = $this->localePrefix($pillarLocale);
                $pillarCopy = $this->localizedClusterCopy($pillarLocale, $cluster);

                $supportsForPillar = BlogPost::published()
                    ->where('cluster_key', $clusterKey)
                    ->where(function ($q) use ($pillarLocale) {
                        if ($pillarLocale === 'en') {
                            $q->where('locale', 'en')->orWhereNull('locale')->orWhere('locale', '');
                        } else {
                            $q->where('locale', $pillarLocale);
                        }
                    })
                    ->where('id', '!=', $pillar->id)
                    ->orderByDesc('published_at')
                    ->limit(6)
                    ->get(['title', 'slug']);

                $pillarItems = [];
                foreach ($supportsForPillar as $sup) {
                    $pillarItems[] = '<li><a href="' . e($pillarPrefix . '/blog/' . $sup->slug) . '">' . e($sup->title) . '</a></li>';
                }
                foreach (array_slice($landingLinks, 0, 3) as $ll) {
                    $llLabel = $this->localizedLandingLabel($ll['url'], $ll['label'], $pillarLocale);
                    $pillarItems[] = '<li><a href="' . e($pillarPrefix . $ll['url']) . '">' . e($llLabel) . '</a></li>';
                }

                if (!empty($pillarItems)) {
                    $pillarBlock = self::RELATED_START
                        . '<section class="cluster-related mt-8 p-5 rounded-xl bg-white/5 border border-white/10">'
                        . '<h2>' . e($pillarCopy['explore_more']) . '</h2>'
                        . '<ul>' . implode('', $pillarItems) . '</ul>'
                        . '</section>'
                        . self::RELATED_END;

                    $nextPillarHtml = $this->upsertMarkedBlock((string) $pillar->content, self::RELATED_START, self::RELATED_END, $pillarBlock);
                    if ($nextPillarHtml !== $pillar->content) {
                        $pillar->update(['content' => $nextPillarHtml]);
                    }
                }
            }
        }

        if ($post->exists && $html !== $post->content) {
            $post->update(['content' => $html]);
        }

        return $html;
    }

    /**
     * Cluster coverage overview for Turkish Filament admin panel.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getClusterOverview(): array
    {
        $hasClusterCol = Schema::hasTable('blog_posts') && Schema::hasColumn('blog_posts', 'cluster_key');
        $posts = $hasClusterCol
            ? BlogPost::published()->get(['id', 'title', 'slug', 'cluster_key', 'is_pillar', 'locale'])
            : collect();

        $overview = [];
        foreach (self::CLUSTERS as $key => $meta) {
            $clusterPosts = $posts->where('cluster_key', $key);
            $pillar = $clusterPosts->firstWhere('is_pillar', fn ($p) => (bool) $p->is_pillar && (($p->locale ?: 'en') === 'en'))
                ?? $clusterPosts->firstWhere('is_pillar', true);
            $supportCount = $clusterPosts->where('is_pillar', false)->count();

            $overview[] = [
                'key' => $key,
                'label' => $meta['label'],
                'en_label' => $meta['en_label'],
                'pillar' => $pillar ? [
                    'id' => $pillar->id,
                    'title' => $pillar->title,
                    'slug' => $pillar->slug,
                    'locale' => $pillar->locale ?: 'en',
                    'url' => $pillar->url,
                ] : null,
                'supports_count' => $supportCount,
                'total_posts' => $clusterPosts->count(),
            ];
        }

        return $overview;
    }

    protected function upsertMarkedBlock(string $html, string $start, string $end, string $block): string
    {
        $i = strpos($html, $start);
        $j = strpos($html, $end);

        if ($i !== false && $j !== false && $j > $i) {
            return substr($html, 0, $i) . $block . substr($html, $j + strlen($end));
        }

        return rtrim($html) . "\n" . $block;
    }

    protected function normalizePlain(string $text): string
    {
        $lower = mb_strtolower(trim($text), 'UTF-8');
        $clean = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $lower) ?? $lower;

        return trim((string) preg_replace('/\s+/u', ' ', $clean));
    }

    /**
     * Tokenize and stem to 5-char root prefixes, ignoring stop words and standalone years.
     * Falls back to unfiltered alphanumeric tokens (>= 2 chars) if all tokens were stop words.
     *
     * @return array<int, string>
     */
    protected function stemTokens(string $text): array
    {
        $norm = $this->normalizePlain($text);
        if ($norm === '') {
            return [];
        }

        $words = preg_split('/\s+/u', $norm, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $stems = [];

        foreach ($words as $w) {
            if (mb_strlen($w, 'UTF-8') < 3) {
                continue;
            }
            if (in_array($w, self::STOP_WORDS, true)) {
                continue;
            }
            $stems[] = mb_substr($w, 0, 5, 'UTF-8');
        }

        if (empty($stems)) {
            foreach ($words as $w) {
                if (mb_strlen($w, 'UTF-8') >= 2) {
                    $stems[] = mb_substr($w, 0, 5, 'UTF-8');
                }
            }
        }

        return array_values(array_unique($stems));
    }

    /**
     * @param  array<int, string>  $a
     * @param  array<int, string>  $b
     */
    protected function jaccard(array $a, array $b): float
    {
        $inter = count(array_intersect($a, $b));
        $union = count(array_unique(array_merge($a, $b)));

        return $union > 0 ? ($inter / $union) : 0.0;
    }
}
