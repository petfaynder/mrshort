<?php

namespace App\Services\Seo;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\FeedbackPost;
use App\Models\Page;
use Illuminate\Support\Facades\Schema;

class SeoContentQualityService
{
    /**
     * AI clichés and robotic filler phrases to reject deterministically.
     */
    protected const AI_CLICHE_PATTERNS = [
        '/\bin today[\'’]s digital landscape\b/i',
        '/\bin today[\'’]s fast[- ]paced (?:digital )?world\b/i',
        '/\bdelve into\b/i',
        '/\bunlock the power of\b/i',
        '/\bever[- ]evolving landscape\b/i',
        '/\brevolutionize the way\b/i',
        '/\bgame[- ]changer in the world of\b/i',
        '/\bit is important to note that\b/i',
        '/\bnavigating the complexities of\b/i',
    ];

    /**
     * Unfinished placeholder or prompt-leak tokens.
     */
    protected const PLACEHOLDER_PATTERNS = [
        '/\[INSERT[^\]]*\]/i',
        '/\[TODO[^\]]*\]/i',
        '/\bTBD\b/',
        '/\{\{[^}]+\}\}/',
        '/\blorem ipsum\b/i',
        '/\b(?:focus_keyword|topic_key|cluster_key)\s*:/i',
        '/\bodak anahtar kelime\s*:/i',
    ];

    public function plainText(?string $html): string
    {
        $raw = (string) ($html ?? '');
        $noScripts = preg_replace('/<(script|style|noscript)[^>]*>[\s\S]*?<\/\1>/i', ' ', $raw) ?? $raw;
        $stripped = strip_tags($noScripts);
        $decoded = html_entity_decode($stripped, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $decoded));
    }

    public function countWords(?string $html): int
    {
        $plain = $this->plainText($html);
        if ($plain === '') {
            return 0;
        }

        $tokens = preg_split('/\s+/u', $plain, -1, PREG_SPLIT_NO_EMPTY);

        return is_array($tokens) ? count($tokens) : 0;
    }

    public function stripBrandSuffix(string $rawTitle, string $brand = 'MRShort'): string
    {
        $escaped = preg_quote($brand, '/');
        $clean = trim((string) preg_replace('/\s+/u', ' ', $rawTitle));
        $clean = trim($clean, "\"'“”");

        $pattern = '/(?:\s*[|\-–—]\s*(?:' . $escaped . '|MrShort))+\s*$/iu';
        while (preg_match($pattern, $clean)) {
            $clean = trim((string) preg_replace($pattern, '', $clean));
        }

        return $clean;
    }

    /**
     * Deterministic meta validation (ported from Amurashop validateMeta).
     *
     * @return array{ok: bool, title: string, description: string, reasons: array<int, string>}
     */
    public function validateMeta(string $rawTitle, string $rawDescription, array $opts = []): array
    {
        $brand = (string) ($opts['brand'] ?? 'MRShort');
        $minTitle = (int) ($opts['min_title'] ?? 35);
        $maxTitle = (int) ($opts['max_title'] ?? 68);
        $minDesc = (int) ($opts['min_desc'] ?? 110);
        $maxDesc = (int) ($opts['max_desc'] ?? 165);

        $title = $this->stripBrandSuffix($rawTitle, $brand);
        $description = trim((string) preg_replace('/\s+/u', ' ', trim($rawDescription)), "\"'“”");

        $reasons = [];
        $titleLen = mb_strlen($title, 'UTF-8');
        $descLen = mb_strlen($description, 'UTF-8');

        if ($titleLen < $minTitle || $titleLen > $maxTitle) {
            $reasons[] = "Meta başlık uzunluğu geçersiz ({$titleLen} kr, {$minTitle}-{$maxTitle} olmalı).";
        }

        if ($title !== '' && preg_match('/^\p{Ll}/u', $title)) {
            $reasons[] = 'Meta başlık küçük harfle başlayamaz.';
        }

        if ($descLen < $minDesc || $descLen > $maxDesc) {
            $reasons[] = "Meta açıklama uzunluğu geçersiz ({$descLen} kr, {$minDesc}-{$maxDesc} olmalı).";
        }

        $combined = $title . ' ' . $description;
        foreach (self::PLACEHOLDER_PATTERNS as $pattern) {
            if (preg_match($pattern, $combined)) {
                $reasons[] = 'Meta alanlarında yer tutucu veya iç sistem terimi tespit edildi.';
                break;
            }
        }

        foreach (self::AI_CLICHE_PATTERNS as $pattern) {
            if (preg_match($pattern, $combined)) {
                $reasons[] = 'Meta alanlarında robotik AI klişesi tespit edildi.';
                break;
            }
        }

        return [
            'ok' => empty($reasons),
            'title' => $title,
            'description' => $description,
            'reasons' => $reasons,
        ];
    }

    /**
     * Deterministic long-form content gate (ported from Amurashop gateLongContent).
     * Missing <table> is ONLY a soft quality-score deduction/warning, never a hard rejection.
     *
     * @return array{ok: bool, word_count: int, h2_count: int, score: int, reasons: array<int, string>, warnings: array<int, string>}
     */
    public function gateLongContent(string $html, array $opts = []): array
    {
        $minWords = (int) ($opts['min_words'] ?? 450);
        $minH2 = (int) ($opts['min_h2'] ?? 3);

        $reasons = [];
        $warnings = [];
        $score = 100;

        $plain = $this->plainText($html);
        $wordCount = $this->countWords($html);
        $h2Count = preg_match_all('/<h2\b/i', $html) ?: 0;
        $h1Count = preg_match_all('/<h1\b/i', $html) ?: 0;

        if ($wordCount < $minWords) {
            $reasons[] = "Yetersiz kelime sayısı ({$wordCount} < {$minWords}).";
            $score -= 30;
        }

        if ($h2Count < $minH2) {
            $reasons[] = "Yetersiz H2 alt başlık sayısı ({$h2Count} < {$minH2}).";
            $score -= 20;
        }

        if ($h1Count > 0) {
            $reasons[] = 'Makale gövdesinde <h1> etiketi bulunmamalıdır (şablon ana H1 üretir).';
            $score -= 15;
        }

        if ($this->hasDegenerateRepetitionLoop($plain)) {
            $reasons[] = 'İçerikte tekrar döngüsü (repetition loop) tespit edildi.';
            $score -= 35;
        }

        if ($this->hasLeftoverMarkdown($html, $plain)) {
            $reasons[] = 'Ham Markdown kalıntısı (##, ** veya ```) tespit edildi.';
            $score -= 20;
        }

        foreach (self::PLACEHOLDER_PATTERNS as $pattern) {
            if (preg_match($pattern, $html) || preg_match($pattern, $plain)) {
                $reasons[] = 'Tamamlanmamış yer tutucu token tespit edildi.';
                $score -= 25;
                break;
            }
        }

        foreach (self::AI_CLICHE_PATTERNS as $pattern) {
            if (preg_match($pattern, $plain)) {
                $reasons[] = 'Yasaklı AI klişesi tespit edildi.';
                $score -= 15;
                break;
            }
        }

        // Soft quality deductions (warnings only — NEVER hard publish rejection)
        if (!preg_match('/<table\b/i', $html)) {
            $warnings[] = 'Karşılaştırma veya veri tablosu (<table>) eksik (önerilen).';
            $score -= 8;
        }

        if (!preg_match('/<(?:ul|ol)\b/i', $html)) {
            $warnings[] = 'Madde işaretli liste (<ul>/<ol>) eksik.';
            $score -= 5;
        }

        $internalLinkCount = preg_match_all('/<a\s+[^>]*href\s*=\s*["\']\//i', $html) ?: 0;
        if ($internalLinkCount < 2) {
            $warnings[] = 'İç bağlantı sayısı 2\'nin altında.';
            $score -= 5;
        }

        return [
            'ok' => empty($reasons),
            'word_count' => $wordCount,
            'h2_count' => $h2Count,
            'score' => max(0, min(100, $score)),
            'reasons' => $reasons,
            'warnings' => $warnings,
        ];
    }

    public function hasDegenerateRepetitionLoop(string $plainText): bool
    {
        if (mb_strlen($plainText, 'UTF-8') < 120) {
            return false;
        }

        // 1. Consecutive identical word burst (e.g. "word word word word" or "100% 100% 100% 100%")
        if (preg_match('/(?:\b([\p{L}\p{N}%$]{3,})\b(?:\s+\1\b){3,})/iu', $plainText)) {
            return true;
        }

        // 2. Identical sentence repeated 4+ times
        $sentences = array_filter(array_map(
            fn (string $s) => mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $s)), 'UTF-8'),
            preg_split('/[.!?]+/u', $plainText) ?: []
        ));

        if (count($sentences) >= 8) {
            $counts = array_count_values($sentences);
            foreach ($counts as $sentence => $cnt) {
                if (mb_strlen((string) $sentence, 'UTF-8') > 35 && $cnt >= 4) {
                    return true;
                }
            }
        }

        return false;
    }

    protected function hasLeftoverMarkdown(string $html, string $plain): bool
    {
        if (str_contains($html, '```') || str_contains($plain, '```')) {
            return true;
        }

        // Markdown heading lines inside text
        if (preg_match('/(?:^|\n)\s*#{2,6}\s+\S+/m', $plain)) {
            return true;
        }

        // Unrendered bold markdown **text**
        if (preg_match('/\*\*[^*\n]{3,80}\*\*/', $plain)) {
            return true;
        }

        return false;
    }

    /**
     * Dice / Jaccard bigram similarity (0.0 .. 1.0) over normalized opening text.
     */
    public function computeBigramSimilarity(string $a, string $b): float
    {
        $normA = $this->normalizeForSimilarity($a);
        $normB = $this->normalizeForSimilarity($b);

        if ($normA === '' || $normB === '') {
            return 0.0;
        }

        $bigramsA = $this->extractWordBigrams($normA);
        $bigramsB = $this->extractWordBigrams($normB);

        if (empty($bigramsA) || empty($bigramsB)) {
            return 0.0;
        }

        $setA = array_unique($bigramsA);
        $setB = array_unique($bigramsB);
        $intersection = count(array_intersect($setA, $setB));
        $union = count(array_unique(array_merge($setA, $setB)));

        return $union > 0 ? ($intersection / $union) : 0.0;
    }

    /**
     * Reject candidate if bigram similarity to any recent published article is >= $threshold (default 0.38).
     *
     * @param  array<int, string>  $recentTexts
     */
    public function tooSimilarToRecent(string $candidate, array $recentTexts, float $threshold = 0.38): bool
    {
        $normalizedThreshold = $threshold > 1.0 ? ($threshold / 100.0) : $threshold;
        $head = mb_substr($this->plainText($candidate), 0, 900, 'UTF-8');

        if ($head === '') {
            return false;
        }

        foreach ($recentTexts as $recent) {
            $recentHead = mb_substr($this->plainText($recent), 0, 900, 'UTF-8');
            if ($recentHead !== '' && $this->computeBigramSimilarity($head, $recentHead) >= $normalizedThreshold) {
                return true;
            }
        }

        return false;
    }

    protected const UNLOCALIZED_EXACT_PATHS = [
        '/register',
        '/login',
        '/dmca',
        '/sitemap.xml',
        '/image-sitemap.xml',
        '/robots.txt',
        '/llms.txt',
        '/llms-full.txt',
        '/indexnow-key.txt',
    ];

    /**
     * Extract structured FAQ pairs from article HTML supporting:
     * 1) <h2>FAQ...</h2> + <h3>Question?</h3><p>Answer</p> (with optional intro/outro <p>)
     * 2) <h2>...common questions...</h2> + <h3>Question?</h3><p>Answer</p>
     * 3) <h2>FAQ...</h2> + <p><strong>Question?</strong><br>Answer</p>
     *
     * @return array<int, array{question: string, answer: string}>
     */
    public function extractFaqsFromHtml(string $html, int $limit = 6): array
    {
        if (trim($html) === '') {
            return [];
        }

        $headingRegex = '/<h2\b[^>]*>[^<]*(?:\bFAQ\b|Frequently\s+Asked|Common\s+Questions|Sıkça\s+Sorulan|Preguntas\s+Frecuentes|Perguntas\s+Frequentes|Häufig\s+gestellte|Questions\s+Fréquentes|الأسئلة\s+الشائعة|अक्सर\s+पूछे\s+जाने)[\s\S]*?<\/h2>/iu';
        if (!preg_match($headingRegex, $html, $hm, PREG_OFFSET_CAPTURE)) {
            return [];
        }

        $sectionStart = $hm[0][1] + strlen($hm[0][0]);
        $tail = substr($html, $sectionStart);

        // Stop at the next <h2> or injected cluster callout marker
        $stopPos = strlen($tail);
        if (preg_match('/<h2\b|<!--cluster-(?:related|pillar)-->/i', $tail, $sm, PREG_OFFSET_CAPTURE)) {
            $stopPos = $sm[0][1];
        }
        $faqSection = substr($tail, 0, $stopPos);

        $faqs = [];

        // Format 1 & 2: <h3>Question</h3> followed by <p>Answer</p>
        if (preg_match_all('/<h3\b[^>]*>([\s\S]*?)<\/h3>\s*<p\b[^>]*>([\s\S]*?)<\/p>/iu', $faqSection, $h3Matches, PREG_SET_ORDER)) {
            foreach ($h3Matches as $m) {
                $q = trim($this->plainText($m[1]));
                $a = trim($this->plainText($m[2]));
                if (mb_strlen($q, 'UTF-8') >= 8 && mb_strlen($a, 'UTF-8') >= 15) {
                    $faqs[] = ['question' => $q, 'answer' => $a];
                }
                if (count($faqs) >= $limit) {
                    break;
                }
            }
        }

        // Format 3: <p><strong>Question?</strong><br>Answer</p> OR <p><strong>Question?</strong></p><p>Answer</p>
        if (empty($faqs) && preg_match_all('/<p\b[^>]*>([\s\S]*?)<\/p>/iu', $faqSection, $pMatches)) {
            $paragraphs = $pMatches[1];
            $pCount = count($paragraphs);
            for ($i = 0; $i < $pCount; $i++) {
                $pInner = $paragraphs[$i];
                if (preg_match('/^\s*<(?:strong|b)\b[^>]*>([\s\S]*?)<\/(?:strong|b)>\s*(?:<br\s*\/?>|\R|:|—|–|-)?\s*([\s\S]+)$/iu', $pInner, $qa)) {
                    $q = trim($this->plainText($qa[1]));
                    $a = trim($this->plainText($qa[2]));
                    if (mb_strlen($q, 'UTF-8') >= 8 && mb_strlen($a, 'UTF-8') >= 15) {
                        $faqs[] = ['question' => $q, 'answer' => $a];
                    }
                } elseif (preg_match('/^\s*<(?:strong|b)\b[^>]*>([\s\S]*?)<\/(?:strong|b)>\s*$/iu', $pInner, $qOnly) && ($i + 1) < $pCount) {
                    $nextInner = $paragraphs[$i + 1];
                    if (!preg_match('/^\s*<(?:strong|b)\b/iu', $nextInner)) {
                        $q = trim($this->plainText($qOnly[1]));
                        $a = trim($this->plainText($nextInner));
                        if (mb_strlen($q, 'UTF-8') >= 8 && mb_strlen($a, 'UTF-8') >= 15) {
                            $faqs[] = ['question' => $q, 'answer' => $a];
                            $i++;
                        }
                    }
                }

                if (count($faqs) >= $limit) {
                    break;
                }
            }
        }

        return $faqs;
    }

    /**
     * Validates internal href="/..." links against real MRShort routes & DB entities.
     * Rewrites obvious aliases and strips dead invented paths to plain anchor text.
     *
     * @return array{html: string, removed: array<int, string>, rewritten: array<string, string>}
     */
    public function sanitizeInternalLinks(string $html): array
    {
        $validState = $this->loadValidInternalPathLookup();
        $removed = [];
        $rewritten = [];

        $aliasMap = [
            '/rates' => '/payout-rates',
            '/cpm-rates' => '/payout-rates',
            '/calculator' => '/cpm-calculator',
            '/calc' => '/cpm-calculator',
            '/signup' => '/register',
            '/sign-up' => '/register',
            '/signin' => '/login',
            '/docs' => '/api-documentation',
            '/api-docs' => '/api-documentation',
            '/ads' => '/advertising-rates',
            '/advertise' => '/advertising-rates',
            '/proof' => '/payment-proof',
            '/payments' => '/payment-proof',
            '/user/register' => '/register',
        ];

        $cleaned = preg_replace_callback(
            '/<a\s+([^>]*?)href\s*=\s*(["\'])(\/[^"\']*)\2([^>]*)>([\s\S]*?)<\/a>/i',
            function (array $m) use ($validState, $aliasMap, &$removed, &$rewritten): string {
                $beforeAttrs = $m[1];
                $quote = $m[2];
                $rawHref = $m[3];
                $afterAttrs = $m[4];
                $inner = $m[5];

                // Reject protocol-relative external URLs like //evil.com/payout-rates
                if (str_starts_with(trim($rawHref), '//')) {
                    $removed[] = $rawHref;

                    return $inner;
                }

                $parsed = parse_url($rawHref);
                $path = '/' . ltrim((string) ($parsed['path'] ?? '/'), '/');
                if ($path !== '/') {
                    $path = rtrim($path, '/');
                }
                $query = isset($parsed['query']) ? '?' . $parsed['query'] : '';
                $fragment = isset($parsed['fragment']) ? '#' . $parsed['fragment'] : '';

                // Strip optional leading non-default locale prefix for route validation
                $localePrefix = '';
                $checkPath = $path;
                $segments = array_values(array_filter(explode('/', trim($path, '/')), fn ($s) => $s !== ''));
                if (!empty($segments) && in_array($segments[0], $validState['non_default_locales'], true)) {
                    $localePrefix = '/' . array_shift($segments);
                    $checkPath = empty($segments) ? '/' : '/' . implode('/', $segments);
                } elseif (!empty($segments) && $segments[0] === 'en') {
                    array_shift($segments);
                    $checkPath = empty($segments) ? '/' : '/' . implode('/', $segments);
                }

                if (isset($aliasMap[$checkPath])) {
                    $mappedPath = $aliasMap[$checkPath];
                    $effectivePrefix = in_array(strtolower($mappedPath), self::UNLOCALIZED_EXACT_PATHS, true) ? '' : $localePrefix;
                    $target = $effectivePrefix . $mappedPath . $query . $fragment;
                    $rewritten[$rawHref] = $target;

                    return "<a {$beforeAttrs}href={$quote}" . e($target) . "{$quote}{$afterAttrs}>{$inner}</a>";
                }

                if ($localePrefix !== '' && in_array(strtolower($checkPath), self::UNLOCALIZED_EXACT_PATHS, true)) {
                    $target = $checkPath . $query . $fragment;
                    $rewritten[$rawHref] = $target;

                    return "<a {$beforeAttrs}href={$quote}" . e($target) . "{$quote}{$afterAttrs}>{$inner}</a>";
                }

                if ($this->isValidInternalPath($checkPath, $validState)) {
                    return $m[0];
                }

                $removed[] = $path;

                return $inner;
            },
            $html
        );

        return [
            'html' => is_string($cleaned) ? $cleaned : $html,
            'removed' => array_values(array_unique($removed)),
            'rewritten' => $rewritten,
        ];
    }

    /**
     * Dry-check internal links without mutating HTML (used by SeoAuditService).
     *
     * @return array<int, string>
     */
    public function findBrokenInternalLinks(string $html): array
    {
        $validState = $this->loadValidInternalPathLookup();
        $broken = [];

        if (!preg_match_all('/<a\s+[^>]*href\s*=\s*["\'](\/[^"\'#?]*)[^"\']*["\']/i', $html, $matches)) {
            return [];
        }

        foreach ($matches[1] as $rawPath) {
            if (str_starts_with(trim((string) $rawPath), '//')) {
                $broken[] = (string) $rawPath;
                continue;
            }

            $path = '/' . ltrim((string) $rawPath, '/');
            if ($path !== '/') {
                $path = rtrim($path, '/');
            }

            $segments = array_values(array_filter(explode('/', trim($path, '/')), fn ($s) => $s !== ''));
            $checkPath = $path;
            $hasLocalePrefix = false;
            if (!empty($segments) && (in_array($segments[0], $validState['non_default_locales'], true) || $segments[0] === 'en')) {
                $hasLocalePrefix = true;
                array_shift($segments);
                $checkPath = empty($segments) ? '/' : '/' . implode('/', $segments);
            }

            if ($hasLocalePrefix && in_array(strtolower($checkPath), self::UNLOCALIZED_EXACT_PATHS, true)) {
                $broken[] = $path;
                continue;
            }

            if (!$this->isValidInternalPath($checkPath, $validState)) {
                $broken[] = $path;
            }
        }

        return array_values(array_unique($broken));
    }

    protected function loadValidInternalPathLookup(): array
    {
        $staticExact = [
            '/',
            '/payout-rates',
            '/cpm-calculator',
            '/faq',
            '/payment-proof',
            '/advertising-rates',
            '/api-documentation',
            '/register',
            '/login',
            '/contact',
            '/feedback',
            '/feedback/roadmap',
            '/privacy-policy',
            '/terms-of-service',
            '/cookie-policy',
            '/alternatives',
            '/monetize',
            '/blog',
            '/sitemap.xml',
            '/image-sitemap.xml',
            '/robots.txt',
            '/llms.txt',
            '/llms-full.txt',
            '/dmca',
        ];

        $competitors = array_merge(
            config('seo.competitor_slugs', ['ouo-io', 'shrinkme-io', 'exe-io', 'cuty-io', 'shrinkearn', 'linkvertise', 'adf-ly']),
            ['ouo', 'shrinkme', 'exe', 'cuty', 'adfly']
        );

        $channels = config('seo.monetize_slugs', ['telegram', 'youtube', 'wordpress', 'discord', 'whatsapp', 'tiktok', 'file-sharing']);

        $blogSlugs = [];
        if (Schema::hasTable('blog_posts')) {
            $blogSlugs = BlogPost::published()->pluck('slug')->map(fn ($s) => strtolower((string) $s))->all();
        }

        $categorySlugs = [];
        if (Schema::hasTable('blog_categories')) {
            $categorySlugs = BlogCategory::where('is_active', true)->pluck('slug')->map(fn ($s) => strtolower((string) $s))->all();
        }

        $pageSlugs = [];
        if (Schema::hasTable('pages')) {
            $pageSlugs = Page::query()->pluck('slug')->map(fn ($s) => strtolower((string) $s))->all();
        }

        $feedbackSlugs = [];
        if (Schema::hasTable('feedback_posts')) {
            $feedbackSlugs = FeedbackPost::query()->pluck('slug')->map(fn ($s) => strtolower((string) $s))->all();
        }

        return [
            'static' => array_flip($staticExact),
            'competitors' => array_flip(array_map('strtolower', $competitors)),
            'channels' => array_flip(array_map('strtolower', $channels)),
            'blogs' => array_flip($blogSlugs),
            'categories' => array_flip($categorySlugs),
            'pages' => array_flip($pageSlugs),
            'feedback' => array_flip($feedbackSlugs),
            'non_default_locales' => array_values(array_filter(
                config('seo.locales.active', ['en', 'tr', 'es', 'pt', 'de', 'fr', 'ar', 'hi']),
                fn ($l) => $l !== config('seo.locales.default', 'en')
            )),
        ];
    }

    protected function isValidInternalPath(string $path, array $lookup): bool
    {
        $lower = strtolower($path);

        if (isset($lookup['static'][$lower])) {
            return true;
        }

        // Allow static assets like /images/...
        if (str_starts_with($lower, '/images/') || str_starts_with($lower, '/storage/')) {
            return true;
        }

        $parts = array_values(array_filter(explode('/', trim($lower, '/')), fn ($s) => $s !== ''));
        if (count($parts) === 2) {
            return match ($parts[0]) {
                'alternatives' => isset($lookup['competitors'][$parts[1]]),
                'monetize' => isset($lookup['channels'][$parts[1]]),
                'blog' => isset($lookup['blogs'][$parts[1]]),
                'page' => isset($lookup['pages'][$parts[1]]),
                'feedback' => isset($lookup['feedback'][$parts[1]]),
                default => false,
            };
        }

        if (count($parts) === 3 && $parts[0] === 'blog' && $parts[1] === 'category') {
            return isset($lookup['categories'][$parts[2]]);
        }

        return false;
    }

    protected function normalizeForSimilarity(string $text): string
    {
        $plain = mb_strtolower($this->plainText($text), 'UTF-8');
        $clean = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $plain) ?? $plain;

        return trim((string) preg_replace('/\s+/u', ' ', $clean));
    }

    /**
     * @return array<int, string>
     */
    protected function extractWordBigrams(string $normalized): array
    {
        $words = preg_split('/\s+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (count($words) < 2) {
            return $words;
        }

        $bigrams = [];
        $limit = count($words) - 1;
        for ($i = 0; $i < $limit; $i++) {
            $bigrams[] = $words[$i] . ' ' . $words[$i + 1];
        }

        return $bigrams;
    }
}
