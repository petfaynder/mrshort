<?php

namespace App\Filament\Http\Middleware;

use Closure;
use Filament\Http\Middleware\AuthenticateSession as BaseAuthenticateSession;

class AuthenticateAdminSession extends BaseAuthenticateSession
{
    public function handle($request, Closure $next)
    {
        if ($request->hasSession() && $request->session()->has('impersonating_from_admin_id')) {
            return $next($request);
        }

        return parent::handle($request, $next);
    }
}
