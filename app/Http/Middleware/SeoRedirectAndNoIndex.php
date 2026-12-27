<?php

namespace App\Http\Middleware;

use App\Models\SeoRedirect;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class SeoRedirectAndNoIndex
{
    private const NOINDEX_ROUTES = [
        'shortlink.redirect',
        'link.ad_step',
        'link.complete',
        'stats',
        'dmca.complaint',
    ];

    private const IGNORED_404_PATTERNS = [
        '/\.(css|js|map|png|jpe?g|gif|webp|svg|ico|woff2?|ttf|eot|txt|xml)$/i',
        '/(wp-login|wp-admin|xmlrpc|phpmyadmin|\.env|\.git|cgi-bin|vendor\/phpunit)/i',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        // 1. Check active 301/302 redirects on GET/HEAD requests (skip admin/api/livewire)
        if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
            $path = '/' . ltrim($request->getPathInfo(), '/');

            if (!str_starts_with($path, '/admin') && !str_starts_with($path, '/livewire') && !str_starts_with($path, '/api')) {
                $redirects = $this->getRedirectMap();
                if (isset($redirects[$path])) {
                    $rule = $redirects[$path];
                    try {
                        SeoRedirect::where('id', $rule['id'])->update([
                            'hits' => DB::raw('hits + 1'),
                            'last_hit_at' => now(),
                        ]);
                    } catch (\Throwable) {
                        // Do not block redirect if analytics update fails
                    }

                    return redirect()->to($rule['to_url'], $rule['status_code']);
                }
            }
        }

        $response = $next($request);

        // 2. Enforce X-Robots-Tag: noindex, nofollow on shortlinks, ad steps, stats, private & admin routes
        $routeName = $request->route()?->getName();
        $path = '/' . ltrim($request->getPathInfo(), '/');
        if (
            ($routeName && in_array($routeName, self::NOINDEX_ROUTES, true))
            || str_starts_with($path, '/admin')
            || str_starts_with($path, '/user/')
            || str_starts_with($path, '/dashboard')
            || str_starts_with($path, '/link/')
            || str_starts_with($path, '/go/')
            || str_starts_with($path, '/stats/')
        ) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        // 3. Log genuine public 404s so admin can convert them into 301 redirects (skip nonexistent shortlink codes)
        if (
            $response->getStatusCode() === 404
            && $request->isMethod('GET')
            && !$request->expectsJson()
            && !in_array($routeName, ['shortlink.redirect', 'dmca.complaint'], true)
        ) {
            $this->logNotFound($request, $path);
        }

        return $response;
    }

    protected function getRedirectMap(): array
    {
        try {
            return Cache::remember('seo_active_redirects_map', 300, function () {
                if (!Schema::hasTable('seo_redirects')) {
                    return [];
                }

                return SeoRedirect::where('is_active', true)
                    ->get(['id', 'from_path', 'to_url', 'status_code'])
                    ->mapWithKeys(fn ($r) => [
                        $r->from_path => [
                            'id' => $r->id,
                            'to_url' => $r->to_url,
                            'status_code' => (int) ($r->status_code ?: 301),
                        ],
                    ])
                    ->toArray();
            });
        } catch (\Throwable) {
            return [];
        }
    }

    protected function logNotFound(Request $request, string $path): void
    {
        if (strlen($path) > 250 || str_starts_with($path, '/admin') || str_starts_with($path, '/livewire')) {
            return;
        }

        foreach (self::IGNORED_404_PATTERNS as $pattern) {
            if (preg_match($pattern, $path)) {
                return;
            }
        }

        try {
            if (!Schema::hasTable('seo_404_logs')) {
                return;
            }

            $now = now();
            $referrer = $request->header('referer') ? substr((string) $request->header('referer'), 0, 500) : null;
            $userAgent = $request->userAgent() ? substr((string) $request->userAgent(), 0, 255) : null;

            $updatePayload = [
                'hits' => DB::raw('hits + 1'),
                'last_seen_at' => $now,
                'updated_at' => $now,
            ];
            if ($referrer !== null) {
                $updatePayload['referrer'] = $referrer;
            }

            $updated = DB::table('seo_404_logs')
                ->where('path', $path)
                ->update($updatePayload);

            if ($updated === 0) {
                try {
                    DB::table('seo_404_logs')->insert([
                        'path' => $path,
                        'referrer' => $referrer,
                        'user_agent' => $userAgent,
                        'hits' => 1,
                        'last_seen_at' => $now,
                        'is_resolved' => false,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                } catch (UniqueConstraintViolationException|QueryException) {
                    DB::table('seo_404_logs')
                        ->where('path', $path)
                        ->update($updatePayload);
                }
            }
        } catch (\Throwable) {
            // Never interrupt 404 rendering
        }
    }
}
