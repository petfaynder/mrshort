<?php

namespace App\Http\Controllers;

use App\Models\Link;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public function fullPageScript()
    {
        if (!Auth::check()) {
            return new RedirectResponse(route('login'));
        }

        return view('user.tools.full-page-script', [
            'user' => Auth::user(),
        ]);
    }

    public function bookmarkletScript()
    {
        if (!Auth::check()) {
            return new RedirectResponse(route('login'));
        }

        return view('user.tools.bookmarklet-script', [
            'user' => Auth::user(),
        ]);
    }

    /**
     * Public Quick-Link endpoint: /quick?token={referral_code}&url={destination}
     * Used by Full Page Script and Browser Bookmarklet to monetize external links on the fly.
     */
    public function quickRedirect(Request $request): RedirectResponse
    {
        $rawUrl = trim((string) $request->query('url', ''));
        $pubCode = trim((string) $request->query('token', ''));

        if ($rawUrl === '' || !filter_var($rawUrl, FILTER_VALIDATE_URL)) {
            return (new RedirectResponse(url('/')))->with('error', 'Invalid destination URL.');
        }

        $publisher = $pubCode !== ''
            ? User::where('referral_code', $pubCode)->first()
            : null;

        if (!$publisher) {
            return new RedirectResponse($rawUrl);
        }

        $validator = app(\App\Services\LinkValidationService::class);
        if (!empty($validator->validate($rawUrl))) {
            return new RedirectResponse($rawUrl);
        }

        // Reuse existing short link for this publisher + URL so repeat clicks don't bloat DB
        $existing = Link::where('user_id', $publisher->id)
            ->where('original_url', $rawUrl)
            ->first();

        if (!$existing) {
            $codeLength = max(4, min(12, (int) setting('link_code_length', 6)));
            $attempts = 0;
            do {
                $code = Str::random($codeLength);
                $attempts++;
            } while (Link::where('code', $code)->exists() && $attempts < 15);

            $existing = Link::create([
                'user_id' => $publisher->id,
                'original_url' => $rawUrl,
                'code' => $code,
            ]);
        }

        return new RedirectResponse(route('shortlink.redirect', $existing->code));
    }
}
