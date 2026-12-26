<?php

namespace App\Jobs;

use App\Models\Link;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CheckDeadLinksJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Maximum execution time in seconds (5 minutes).
     * Prevents workers from getting stuck on large link lists.
     */
    public int $timeout = 300;

    /**
     * Number of times the job may be attempted.
     */
    public int $tries = 1;

    /**
     * Create a new job instance.
     *
     * @param int   $userId   The user whose links should be checked.
     * @param array $linkIds  Specific link IDs to check (empty = all recent 100).
     * @param string $cacheKey Unique key so the Livewire component can poll results.
     */
    public function __construct(
        public readonly int    $userId,
        public readonly array  $linkIds,
        public readonly string $cacheKey,
    ) {}

    /**
     * Execute the job — check each URL and cache the result map.
     */
    public function handle(): void
    {
        Log::info('CheckDeadLinksJob started', [
            'user_id'  => $this->userId,
            'link_count' => count($this->linkIds),
        ]);

        $links = Link::whereIn('id', $this->linkIds)
            ->where('user_id', $this->userId)
            ->get();

        $results = [];
        foreach ($links as $link) {
            $results[$link->id] = $this->checkUrl($link->original_url);
        }

        // Store results in cache for 10 minutes so Livewire can retrieve them
        Cache::put($this->cacheKey, [
            'status'    => 'done',
            'results'   => $results,
            'completed' => now()->toIso8601String(),
        ], now()->addMinutes(10));

        Log::info('CheckDeadLinksJob completed', [
            'user_id'  => $this->userId,
            'checked'  => count($results),
            'cache_key' => $this->cacheKey,
        ]);
    }

    /**
     * Handle a job failure — store an error state in the cache so the UI
     * can surface a friendly message instead of spinning forever.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('CheckDeadLinksJob failed', [
            'user_id' => $this->userId,
            'error'   => $exception->getMessage(),
        ]);

        Cache::put($this->cacheKey, [
            'status' => 'failed',
            'error'  => $exception->getMessage(),
        ], now()->addMinutes(5));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Private helpers
    // ─────────────────────────────────────────────────────────────────────────

    private function isPublicIp(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) !== false;
    }

    private function validateSafePublicUrl(string $url): ?string
    {
        $parsed = parse_url(trim($url));
        if (!$parsed || empty($parsed['scheme']) || empty($parsed['host'])) {
            return 'Invalid URL';
        }

        $scheme = strtolower((string) $parsed['scheme']);
        if (!in_array($scheme, ['http', 'https'], true)) {
            return 'Blocked Scheme';
        }

        $host = trim((string) $parsed['host'], '[]');
        if ($host === '' || strtolower($host) === 'localhost') {
            return 'Blocked Host';
        }

        // Direct IP check
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return $this->isPublicIp($host) ? null : 'Blocked IP';
        }

        // Resolve DNS (IPv4 + IPv6) and verify every resolved IP is public
        $resolvedIps = [];
        $ipv4List = @gethostbynamel($host);
        if (is_array($ipv4List)) {
            $resolvedIps = array_merge($resolvedIps, $ipv4List);
        } else {
            $singleIp = @gethostbyname($host);
            if ($singleIp && $singleIp !== $host && filter_var($singleIp, FILTER_VALIDATE_IP) !== false) {
                $resolvedIps[] = $singleIp;
            }
        }

        if (function_exists('dns_get_record')) {
            $aaaa = @dns_get_record($host, DNS_AAAA);
            if (is_array($aaaa)) {
                foreach ($aaaa as $record) {
                    if (!empty($record['ipv6'])) {
                        $resolvedIps[] = $record['ipv6'];
                    }
                }
            }
        }

        if (empty($resolvedIps)) {
            return 'DNS Error';
        }

        foreach (array_unique($resolvedIps) as $ip) {
            if (!$this->isPublicIp($ip)) {
                return 'Blocked IP';
            }
        }

        return null;
    }

    private function checkUrl(string $url): array
    {
        $ssrfError = $this->validateSafePublicUrl($url);
        if ($ssrfError !== null) {
            return ['status' => 'dead', 'code' => $ssrfError];
        }

        try {
            $baseRequest = Http::timeout(10)
                ->withoutRedirecting()
                ->withOptions(['stream' => true])
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                ]);

            if (!app()->isProduction()) {
                $baseRequest = $baseRequest->withoutVerifying();
            }

            // Try lightweight HEAD request first
            $response = (clone $baseRequest)->head($url);
            $status = $response->status();
            $response->toPsrResponse()->getBody()->close();

            // Fallback to ranged GET (first 1KB streamed) if server rejects HEAD
            if (in_array($status, [403, 405, 501], true)) {
                $response = (clone $baseRequest)
                    ->withHeaders(['Range' => 'bytes=0-1023'])
                    ->get($url);
                $status = $response->status();
                $response->toPsrResponse()->getBody()->close();
            }

            if (($status >= 200 && $status < 400) || $status === 206) {
                return ['status' => 'alive', 'code' => $status];
            } elseif ($status >= 400 && $status < 600) {
                return ['status' => 'dead', 'code' => $status];
            }

            return ['status' => 'warning', 'code' => $status];
        } catch (\Exception $e) {
            $message = $e->getMessage();
            $error = match (true) {
                str_contains($message, 'cURL error 28') => 'Timeout',
                str_contains($message, 'cURL error 6')  => 'DNS Error',
                default => substr($message, 0, 30) . '...',
            };

            return ['status' => 'dead', 'code' => $error];
        }
    }
}
