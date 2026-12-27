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
            $referer = trim((string) $request->headers->get('referer', ''));
            if ($referer === '') {
                return $next($request);
            }

            $refPath = '/' . ltrim((string) parse_url($referer, PHP_URL_PATH), '/');
            if ($this->isAdminPath($refPath)) {
                return $next($request);
            }

            $refLocale = $this->resolveLocaleFromPublicPath($refPath);
            app()->setLocale($refLocale);
            Carbon::setLocale($refLocale);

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
