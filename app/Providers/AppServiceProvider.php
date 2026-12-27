<?php

namespace App\Providers;

use App\Http\Middleware\SetPublicLocale;
use Carbon\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Register User Observer for referral rewards
        \App\Models\User::observe(\App\Observers\UserObserver::class);

        // Statlessly preserve public /{locale}/... URL-prefix locale across Livewire /livewire/update AJAX calls
        if (class_exists(Livewire::class)) {
            Livewire::listen('hydrate', function (): void {
                $req = request();
                $path = '/' . ltrim($req->getPathInfo(), '/');
                if ($path !== '/livewire' && !str_starts_with($path, '/livewire/')) {
                    return;
                }

                $referer = trim((string) $req->headers->get('referer', ''));
                if ($referer === '') {
                    return;
                }

                $refPath = '/' . ltrim((string) parse_url($referer, PHP_URL_PATH), '/');
                if ($refPath === '/admin' || str_starts_with($refPath, '/admin/')) {
                    return;
                }

                $resolved = app(SetPublicLocale::class)->resolveLocaleFromPublicPath($refPath);
                app()->setLocale($resolved);
                Carbon::setLocale($resolved);
            });
        }
    }
}
