<?php

namespace App\Http\Middleware;

use App\Services\Seo\SeoLocaleService;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetPublicLocale
{
    public function __construct(
        protected SeoLocaleService $localeService
    ) {}

    /**
     * Strictly stateless URL-prefix-only public locale middleware.
     * Never writes to session or cookies.
     * Leaves /admin untouched; derives public locale from Referer path prefix on /livewire/* updates;
     * resets all non-prefixed paths (including /dashboard, /user/*, auth, shortlinks) to 'en'.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $path = '/' . ltrim($request->getPathInfo(), '/');

        if ($this->isAdminPath($path)) {
            return $next($request);
        }

        if ($this->isLivewirePath($path)) {
            $refPath = $this->resolveLivewireSourcePath($request);
            if ($refPath !== null && $this->isAdminPath($refPath)) {
                return $next($request);
            }

            $refLocale = $this->resolveLocaleFromLivewireRequest($request);
            if ($refLocale !== null) {
                app()->setLocale($refLocale);
                Carbon::setLocale($refLocale);
            }

            return $next($request);
        }

        $locale = null;

        if (!$this->isNonLocalizedAppPath($path)) {
            $routeLocale = $request->route('locale');
            if (is_string($routeLocale) && $routeLocale !== '') {
                $locale = $routeLocale;
            } else {
                $locale = $this->extractPrefixLocale($path);
            }
        }

        if (is_string($locale) && in_array($locale, $this->localeService->nonDefaultLocales(), true)) {
            app()->setLocale($locale);
            Carbon::setLocale($locale);
        } else {
            $default = $this->localeService->defaultLocale();
            app()->setLocale($default);
            Carbon::setLocale($default);
        }

        return $next($request);
    }

    public function resolveLocaleFromLivewireRequest(Request $request): ?string
    {
        $referer = trim((string) $request->headers->get('referer', ''));
        if ($referer !== '') {
            $refPath = '/' . ltrim((string) parse_url($referer, PHP_URL_PATH), '/');
            if ($this->isAdminPath($refPath)) {
                return null;
            }

            return $this->resolveLocaleFromPublicPath($refPath);
        }

        $snapshotRaw = $request->input('components.0.snapshot');
        if (is_string($snapshotRaw) && $snapshotRaw !== '') {
            $decoded = json_decode($snapshotRaw, true);
            if (is_array($decoded)) {
                $memoPath = data_get($decoded, 'memo.path');
                if (is_string($memoPath) && trim($memoPath) !== '') {
                    $normPath = '/' . ltrim(trim($memoPath), '/');
                    if ($this->isAdminPath($normPath)) {
                        return null;
                    }
                    if ($this->isNonLocalizedAppPath($normPath)) {
                        return $this->localeService->defaultLocale();
                    }
                    $prefixLoc = $this->extractPrefixLocale($normPath);
                    if ($prefixLoc !== null) {
                        return $prefixLoc;
                    }
                }

                $memoLocale = data_get($decoded, 'memo.locale');
                if (is_string($memoLocale) && in_array($memoLocale, $this->localeService->activeLocales(), true)) {
                    return $memoLocale;
                }
            }
        }

        return null;
    }

    public function resolveLivewireSourcePath(Request $request): ?string
    {
        $referer = trim((string) $request->headers->get('referer', ''));
        if ($referer !== '') {
            return '/' . ltrim((string) parse_url($referer, PHP_URL_PATH), '/');
        }

        $snapshotRaw = $request->input('components.0.snapshot');
        if (is_string($snapshotRaw) && $snapshotRaw !== '') {
            $decoded = json_decode($snapshotRaw, true);
            if (is_array($decoded)) {
                $memoPath = data_get($decoded, 'memo.path');
                if (is_string($memoPath) && trim($memoPath) !== '') {
                    return '/' . ltrim(trim($memoPath), '/');
                }

                $memoLocale = data_get($decoded, 'memo.locale');
                if (is_string($memoLocale) && in_array($memoLocale, $this->localeService->nonDefaultLocales(), true)) {
                    return '/' . $memoLocale;
                }
            }
        }

        return null;
    }

    public function resolveLocaleFromPublicPath(string $path): string
    {
        $normalized = '/' . ltrim($path, '/');
        if ($this->isNonLocalizedAppPath($normalized)) {
            return $this->localeService->defaultLocale();
        }

        $prefixLocale = $this->extractPrefixLocale($normalized);

        return $prefixLocale ?? $this->localeService->defaultLocale();
    }

    protected function extractPrefixLocale(string $path): ?string
    {
        $segments = explode('/', ltrim($path, '/'));
        $firstSegment = $segments[0] ?? '';

        return in_array($firstSegment, $this->localeService->nonDefaultLocales(), true)
            ? $firstSegment
            : null;
    }

    protected function isAdminPath(string $path): bool
    {
        return $path === '/admin' || str_starts_with($path, '/admin/');
    }

    protected function isLivewirePath(string $path): bool
    {
        return $path === '/livewire' || str_starts_with($path, '/livewire/');
    }

    protected function isNonLocalizedAppPath(string $path): bool
    {
        $appPrefixes = [
            '/dashboard',
            '/user/',
            '/profile',
            '/link/',
            '/go/',
            '/stats/',
            '/api',
            '/login',
            '/register',
            '/logout',
            '/forgot-password',
            '/reset-password',
            '/verify-email',
            '/confirm-password',
            '/auth/',
            '/dmca',
            '/payment/',
            '/tutorial/',
        ];

        foreach ($appPrefixes as $prefix) {
            if ($path === rtrim($prefix, '/') || str_starts_with($path, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
