<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

class CaptureReferralCode
{
    /**
     * Capture incoming ?ref= or ?referral_code= parameter into session and 30-day cookie.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $rawCode = null;

        if ($request->filled('ref')) {
            $rawCode = (string) $request->input('ref');
        } elseif ($request->filled('referral_code')) {
            $rawCode = (string) $request->input('referral_code');
        }

        if ($rawCode !== null) {
            $cleanCode = substr((string) preg_replace('/[^A-Za-z0-9_-]/', '', trim($rawCode)), 0, 32);

            if ($cleanCode !== '') {
                if ($request->hasSession()) {
                    $request->session()->put('referral_code', $cleanCode);
                }

                Cookie::queue(Cookie::make('mrshort_ref', $cleanCode, 60 * 24 * 30));
            }
        }

        return $next($request);
    }
}
