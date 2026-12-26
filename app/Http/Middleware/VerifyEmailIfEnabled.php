<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyEmailIfEnabled
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (
            ($request->hasSession() && $request->session()->has('impersonating_from_admin_id'))
            || session()->has('impersonating_from_admin_id')
        ) {
            return $next($request);
        }

        if (!filter_var(setting('email_account_activation', true), FILTER_VALIDATE_BOOLEAN)) {
            return $next($request);
        }

        if (
            $request->user()
            && $request->user() instanceof MustVerifyEmail
            && !$request->user()->hasVerifiedEmail()
        ) {
            return $request->expectsJson()
                ? abort(403, 'Your email address is not verified.')
                : redirect()->route('verification.notice');
        }

        return $next($request);
    }
}
