<?php

namespace App\Services\Seo;

use Illuminate\Support\Facades\Route;

class SeoLocaleService
{
    public const DEFAULT_LOCALE = 'en';

    /**
     * @return array<int, string>
     */
    public function activeLocales(): array
    {
        $locales = config('seo.locales.active', ['en', 'tr', 'es', 'pt', 'de', 'fr', 'ar', 'hi']);

        return array_values(array_unique(array_map('strval', $locales)));
    }

    /**
     * @return array<int, string>
     */
    public function nonDefaultLocales(): array
    {
        $default = $this->defaultLocale();

        return array_values(array_filter($this->activeLocales(), fn (string $l) => $l !== $default));
    }

    public function defaultLocale(): string
    {
        return (string) config('seo.locales.default', self::DEFAULT_LOCALE);
    }

    public function currentLocale(): string
    {
        $current = (string) app()->getLocale();

        return in_array($current, $this->activeLocales(), true)
            ? $current
            : $this->defaultLocale();
    }

    public function isRtl(?string $locale = null): bool
    {
        $target = $locale ?: $this->currentLocale();
        $rtl = config('seo.locales.rtl', ['ar']);

        return in_array($target, $rtl, true);
    }

    public function dir(?string $locale = null): string
    {
        return $this->isRtl($locale) ? 'rtl' : 'ltr';
    }

    public function localeMeta(?string $locale = null): array
    {
        $target = $locale ?: $this->currentLocale();
        $meta = config('seo.locales.meta', []);

        return $meta[$target] ?? $meta[$this->defaultLocale()] ?? [
            'name' => 'English',
            'native' => 'English',
            'code' => 'EN',
            'hreflang' => 'en',
            'og_locale' => 'en_US',
        ];
    }

    /**
     * @return array<string, array<string, string>>
     */
    public function allLocaleMeta(): array
    {
        $meta = config('seo.locales.meta', []);
        $result = [];

        foreach ($this->activeLocales() as $code) {
            $result[$code] = $meta[$code] ?? [
                'name' => strtoupper($code),
                'native' => strtoupper($code),
                'code' => strtoupper($code),
                'hreflang' => $code,
                'og_locale' => $code,
            ];
        }

        return $result;
    }

    public function ogLocale(?string $locale = null): string
    {
        return (string) ($this->localeMeta($locale)['og_locale'] ?? 'en_US');
    }

    /**
     * @return array<int, string>
     */
    public function alternateOgLocales(?string $locale = null): array
    {
        $current = $locale ?: $this->currentLocale();
        $alternates = [];

        foreach ($this->activeLocales() as $code) {
            if ($code !== $current) {
                $alternates[] = $this->ogLocale($code);
            }
        }

        return $alternates;
    }

    public function baseUrl(): string
    {
        return rtrim((string) config('app.url', url('/')), '/');
    }

    public function localizedUrl(string $routeName, array $params = [], ?string $locale = null): string
    {
        $target = $locale ?: $this->currentLocale();
        if (!in_array($target, $this->activeLocales(), true)) {
            $target = $this->defaultLocale();
        }

        $baseRoute = str_starts_with($routeName, 'localized.')
            ? substr($routeName, strlen('localized.'))
            : $routeName;

        $cleanParams = $params;
        unset(
            $cleanParams['locale'],
            $cleanParams['view'],
            $cleanParams['data'],
            $cleanParams['status'],
            $cleanParams['headers']
        );

        if ($target === $this->defaultLocale()) {
            if (Route::has($baseRoute)) {
                return route($baseRoute, $cleanParams);
            }

            return $this->baseUrl() . '/';
        }

        $localizedRoute = 'localized.' . $baseRoute;
        if (Route::has($localizedRoute)) {
            return route($localizedRoute, array_merge(['locale' => $target], $cleanParams));
        }

        // Unlocalized registered route (e.g. login, register, dmca.complaint): return valid route instead of 404 /{locale}/...
        if (Route::has($baseRoute)) {
            return route($baseRoute, $cleanParams);
        }

        return $this->baseUrl() . '/' . $target;
    }

    public function localizedPath(string $path, ?string $locale = null): string
    {
        $target = $locale ?: $this->currentLocale();
        if (!in_array($target, $this->activeLocales(), true)) {
            $target = $this->defaultLocale();
        }

        $normalized = '/' . ltrim($path, '/');
        if ($normalized !== '/') {
            $normalized = rtrim($normalized, '/');
        }

        if ($target === $this->defaultLocale()) {
            return $this->baseUrl() . ($normalized === '/' ? '/' : $normalized);
        }

        return $this->baseUrl() . '/' . $target . ($normalized === '/' ? '' : $normalized);
    }

    public function localizedCurrentUrl(?string $locale = null): string
    {
        $target = $locale ?: $this->currentLocale();
        if (!in_array($target, $this->activeLocales(), true)) {
            $target = $this->defaultLocale();
        }

        $req = request();
        $reqPath = '/' . ltrim((string) $req->getPathInfo(), '/');
        $route = $req->route();
        $routeName = $route?->getName();

        if (
            $reqPath === '/livewire'
            || str_starts_with($reqPath, '/livewire/')
            || ($routeName && str_starts_with($routeName, 'livewire.'))
        ) {
            $sourcePath = app(\App\Http\Middleware\SetPublicLocale::class)->resolveLivewireSourcePath($req) ?? '/';
            $segments = array_values(array_filter(explode('/', $sourcePath), fn ($s) => $s !== ''));
            if (!empty($segments) && in_array($segments[0], $this->activeLocales(), true)) {
                array_shift($segments);
            }
            $cleanPath = empty($segments) ? '/' : '/' . implode('/', $segments);

            return $this->localizedPath($cleanPath, $target);
        }

        if ($routeName) {
            $baseRoute = str_starts_with($routeName, 'localized.')
                ? substr($routeName, strlen('localized.'))
                : $routeName;

            $allowedParamNames = array_flip($route->parameterNames());
            $params = array_intersect_key($route->parameters(), $allowedParamNames);
            unset($params['locale']);

            $localizedRoute = 'localized.' . $baseRoute;
            if ($target === $this->defaultLocale() || Route::has($localizedRoute) || Route::has($baseRoute)) {
                return $this->localizedUrl($baseRoute, $params, $target);
            }
        }

        $path = '/' . ltrim((string) request()->getPathInfo(), '/');
        $segments = array_values(array_filter(explode('/', $path), fn ($s) => $s !== ''));
        if (!empty($segments) && in_array($segments[0], $this->activeLocales(), true)) {
            array_shift($segments);
        }

        $cleanPath = empty($segments) ? '/' : '/' . implode('/', $segments);

        return $this->localizedPath($cleanPath, $target);
    }

    /**
     * @return array<string, string>
     */
    public function alternatesForCurrentRoute(?string $customBaseRoute = null, array $params = [], ?array $onlyLocales = null): array
    {
        if ($onlyLocales !== null) {
            $allowed = array_values(array_intersect($this->activeLocales(), $onlyLocales));
        } else {
            $routeName = $customBaseRoute ?: request()->route()?->getName();
            $baseRoute = $routeName
                ? (str_starts_with($routeName, 'localized.') ? substr($routeName, strlen('localized.')) : $routeName)
                : null;

            if ($baseRoute && Route::has($baseRoute) && !Route::has('localized.' . $baseRoute)) {
                $allowed = [$this->defaultLocale()];
            } else {
                $allowed = $this->activeLocales();
            }
        }

        if (empty($allowed)) {
            $allowed = [$this->defaultLocale()];
        }

        $alternates = [];
        foreach ($allowed as $loc) {
            if ($customBaseRoute) {
                $alternates[$loc] = $this->localizedUrl($customBaseRoute, $params, $loc);
            } else {
                $alternates[$loc] = $this->localizedCurrentUrl($loc);
            }
        }

        $alternates['x-default'] = $alternates[$this->defaultLocale()]
            ?? ($customBaseRoute
                ? $this->localizedUrl($customBaseRoute, $params, $this->defaultLocale())
                : $this->localizedCurrentUrl($this->defaultLocale()));

        return $alternates;
    }
}
