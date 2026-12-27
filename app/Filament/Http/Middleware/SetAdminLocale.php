<?php

namespace App\Filament\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetAdminLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale('tr');
        Carbon::setLocale('tr');

        return $next($request);
    }
}
