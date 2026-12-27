<?php

namespace App\Services\Seo;

class SeoSchemaBuilder
{
    public function baseUrl(): string
    {
        return rtrim((string) config('app.url', url('/')), '/');
    }

    public function siteName(): string
    {
        $name = function_exists('setting') ? setting('site_name') : null;
        if ($name) {
            return (string) $name;
        }

        $appName = config('app.name');

        return ($appName && $appName !== 'Laravel') ? (string) $appName : 'MRShort';
    }

    public function defaultOgImage(): string
    {
        $configured = function_exists('setting') ? setting('seo_og_image') : null;
        if ($configured) {
            if (str_starts_with($configured, 'http://') || str_starts_with($configured, 'https://')) {
                return $configured;
            }
            if (!str_ends_with(strtolower($configured), '.svg')) {
                return url($configured);
            }
        }

        return asset('images/og/mrshort-og-default.png');
    }

    public function buildGraph(array $nodes): string
    {
        $cleanNodes = array_values(array_filter($nodes, fn ($node) => is_array($node) && !empty($node)));

        $payload = [
            '@context' => 'https://schema.org',
            '@graph' => $cleanNodes,
        ];

        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);

        return $json !== false ? $json : '{}';
    }

    public function brandLogoUrl(): string
    {
        $configured = function_exists('setting') ? trim((string) setting('logo_url', '')) : '';
        if ($configured !== '') {
            if (str_starts_with($configured, 'http://') || str_starts_with($configured, 'https://')) {
                return $configured;
            }

            return url('/' . ltrim($configured, '/'));
        }

        return $this->defaultOgImage();
    }

    public function organization(?string $logoUrl = null): array
    {
        $baseUrl = $this->baseUrl();

        return [
            '@type' => 'Organization',
            '@id' => $baseUrl . '/#organization',
            'name' => $this->siteName(),
            'url' => $baseUrl,
            'logo' => $logoUrl ?: $this->brandLogoUrl(),
        ];
    }

    public function website(?string $locale = null): array
    {
        $baseUrl = $this->baseUrl();
        $lang = $locale ?: app()->getLocale() ?: 'en';

        return [
            '@type' => 'WebSite',
            '@id' => $baseUrl . '/#website',
            'url' => $baseUrl,
            'name' => $this->siteName(),
            'inLanguage' => $lang,
            'publisher' => ['@id' => $baseUrl . '/#organization'],
        ];
    }

    /**
     * @param  array<int, array{name: string, url?: string, item?: string}>  $items
     */
    public function breadcrumb(array $items): array
    {
        $listItems = [];
        $position = 1;

        foreach ($items as $entry) {
            $name = trim((string) ($entry['name'] ?? ''));
            $url = (string) ($entry['url'] ?? $entry['item'] ?? '');
            if ($name === '' || $url === '') {
                continue;
            }

            $listItems[] = [
                '@type' => 'ListItem',
                'position' => $position++,
                'name' => $name,
                'item' => $url,
            ];
        }

        if (empty($listItems)) {
            return [];
        }

        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => $listItems,
        ];
    }

    /**
     * @param  array<int, array{question?: string, answer?: string, q?: string, a?: string}>  $faqs
     */
    public function faqPage(array $faqs, ?string $url = null, ?string $inLanguage = null): array
    {
        $entities = [];

        foreach ($faqs as $faq) {
            $question = trim(strip_tags((string) ($faq['question'] ?? $faq['q'] ?? '')));
            $answer = trim(strip_tags((string) ($faq['answer'] ?? $faq['a'] ?? '')));

            if ($question === '' || $answer === '') {
                continue;
            }

            $entities[] = [
                '@type' => 'Question',
                'name' => $question,
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $answer,
                ],
            ];
        }

        if (empty($entities)) {
            return [];
        }

        $schema = [
            '@type' => 'FAQPage',
            'inLanguage' => $inLanguage ?: (app()->getLocale() ?: 'en'),
            'mainEntity' => $entities,
        ];

        if ($url) {
            $schema['url'] = $url;
        }

        return $schema;
    }

    public function article(array $data): array
    {
        $baseUrl = $this->baseUrl();
        $siteName = $this->siteName();

        $schema = [
            '@type' => 'Article',
            'headline' => (string) ($data['headline'] ?? $data['title'] ?? ''),
            'description' => (string) ($data['description'] ?? ''),
            'image' => (string) ($data['image'] ?? $this->defaultOgImage()),
            'datePublished' => (string) ($data['datePublished'] ?? ''),
            'dateModified' => (string) ($data['dateModified'] ?? $data['datePublished'] ?? ''),
            'inLanguage' => (string) ($data['inLanguage'] ?? app()->getLocale() ?: 'en'),
            'author' => [
                '@type' => 'Person',
                'name' => (string) ($data['author'] ?? $siteName . ' Editorial'),
            ],
            'publisher' => [
                '@type' => 'Organization',
                '@id' => $baseUrl . '/#organization',
                'name' => $siteName,
                'url' => $baseUrl,
            ],
            'mainEntityOfPage' => (string) ($data['mainEntityOfPage'] ?? url()->current()),
        ];

        if (!empty($data['keywords'])) {
            $schema['keywords'] = $data['keywords'];
        }

        return $schema;
    }

    public function softwareApplication(array $overrides = []): array
    {
        $baseUrl = $this->baseUrl();
        $siteName = $this->siteName();

        return array_merge([
            '@type' => 'SoftwareApplication',
            'name' => $siteName,
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Web',
            'url' => $baseUrl,
            'description' => function_exists('setting')
                ? (string) setting('seo_description', 'Turn your links into revenue. Get the highest CPM rates in the industry, instant payouts, and powerful analytics.')
                : 'Turn your links into revenue with high CPM link monetization.',
            'offers' => [
                '@type' => 'Offer',
                'price' => '0',
                'priceCurrency' => 'USD',
            ],
        ], $overrides);
    }

    public function webApplication(array $overrides = []): array
    {
        $baseUrl = $this->baseUrl();
        $siteName = $this->siteName();

        return array_merge([
            '@type' => 'WebApplication',
            'name' => $siteName . ' Web App',
            'url' => $baseUrl,
            'applicationCategory' => 'FinanceApplication',
            'operatingSystem' => 'Web',
            'offers' => [
                '@type' => 'Offer',
                'price' => '0',
                'priceCurrency' => 'USD',
            ],
        ], $overrides);
    }

    public function service(array $overrides = []): array
    {
        $baseUrl = $this->baseUrl();
        $siteName = $this->siteName();

        return array_merge([
            '@type' => 'Service',
            'name' => $siteName . ' Link Monetization & Advertising Network',
            'serviceType' => 'URL Shortener & Self-Serve Traffic Advertising',
            'provider' => ['@id' => $baseUrl . '/#organization'],
            'areaServed' => 'Worldwide',
            'url' => $baseUrl,
        ], $overrides);
    }
}
