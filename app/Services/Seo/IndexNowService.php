<?php

namespace App\Services\Seo;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class IndexNowService
{
    public function getKey(): string
    {
        $key = (string) setting('seo_indexnow_key', config('seo.indexnow_key', ''));

        if (empty($key)) {
            $key = Str::lower(Str::random(32));
            try {
                SiteSetting::set('seo_indexnow_key', $key, 'seo');
            } catch (\Throwable) {
                // fallback if DB not ready
            }
        }

        return $key;
    }

    /**
     * Submit one or more URLs to IndexNow (Bing, Yandex, Naver, Seznam).
     */
    public function submit(array|string $urls): array
    {
        $urlList = is_array($urls) ? array_values(array_filter($urls)) : [$urls];
        if (empty($urlList)) {
            return ['ok' => false, 'message' => 'No URLs provided'];
        }

        $appUrl = rtrim(config('app.url', 'https://mrshort.io'), '/');
        $host = parse_url($appUrl, PHP_URL_HOST);

        if (!$host || in_array($host, ['localhost', '127.0.0.1'], true)) {
            return ['ok' => false, 'message' => 'Skipped IndexNow on local host'];
        }

        $key = $this->getKey();
        $keyLocation = "{$appUrl}/indexnow-key.txt";

        try {
            $response = Http::timeout(8)->post('https://api.indexnow.org/indexnow', [
                'host' => $host,
                'key' => $key,
                'keyLocation' => $keyLocation,
                'urlList' => $urlList,
            ]);

            $ok = $response->successful() || in_array($response->status(), [200, 202], true);

            if (!$ok) {
                Log::warning('IndexNow submission failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            }

            return [
                'ok' => $ok,
                'status' => $response->status(),
                'submitted' => count($urlList),
            ];
        } catch (\Throwable $e) {
            Log::warning('IndexNow request error: ' . $e->getMessage());
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }
}
