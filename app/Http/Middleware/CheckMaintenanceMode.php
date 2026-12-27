<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckMaintenanceMode
{
    /**
     * Paths that should be excluded from maintenance mode
     */
    protected array $except = [
        'admin',
        'admin/*',
        'livewire/*',
        'filament/*',
        'payment/*',
        'up',
        'login',
        'logout',
        'register',
        'forgot-password',
        'reset-password/*',
    ];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        foreach ($this->except as $pattern) {
            if ($request->is($pattern)) {
                return $next($request);
            }
        }

        if (
            ($request->hasSession() && $request->session()->has('impersonating_from_admin_id'))
            || session()->has('impersonating_from_admin_id')
        ) {
            return $next($request);
        }

        $maintenanceMode = filter_var(setting('maintenance_mode', false), FILTER_VALIDATE_BOOLEAN);

        if ($maintenanceMode) {
            if (auth()->check() && auth()->user()->is_admin) {
                return $next($request);
            }

            $message = setting('maintenance_message', 'We are currently performing maintenance. Please check back soon.');

            return response()->view('errors.maintenance', [
                'message' => $message,
                'siteName' => setting('site_name', config('app.name')),
            ], 503);
        }

        return $next($request);
    }
}
