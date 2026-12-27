<?php

namespace App\Http\Controllers;

use App\Models\Domain;
use App\Models\Link;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class UserController extends Controller
{
    private function ensureReferralCode(User $user): void
    {
        if (!empty($user->referral_code)) {
            return;
        }

        do {
            $code = Str::random(8);
        } while (User::where('referral_code', $code)->exists());

        $user->update(['referral_code' => $code]);
    }

    public function apiUser(Request $request)
    {
        return response()->json($request->user());
    }

    private function makeRedirect(Request $request, string $url, int $status = 302): RedirectResponse
    {
        $response = new RedirectResponse($url, $status);
        $response->setRequest($request);
        if ($request->hasSession()) {
            $response->setSession($request->session());
        } elseif (app()->bound('session.store')) {
            $response->setSession(app('session.store'));
        }

        return $response;
    }

    public function fullPageScript(Request $request)
    {
        if (!Auth::check()) {
            return $this->makeRedirect($request, route('login'));
        }

        $user = Auth::user();
        $this->ensureReferralCode($user);

        return view('user.tools.full-page-script', [
            'user' => $user,
        ]);
    }

    public function bookmarkletScript(Request $request)
    {
        if (!Auth::check()) {
            return $this->makeRedirect($request, route('login'));
        }

        $user = Auth::user();
        $this->ensureReferralCode($user);

        return view('user.tools.bookmarklet-script', [
            'user' => $user,
        ]);
    }

    /**
     * Public Quick-Link endpoint: /quick?token={referral_code}&url={destination}[&mode=bookmarklet]
     * Used by Full Page Script and Browser Bookmarklet to monetize external links on the fly.
     */
    public function quickRedirect(Request $request): RedirectResponse|View
    {
        $rawUrl = trim((string) $request->query('url', ''));
        $pubCode = trim((string) $request->query('token', ''));

        if ($rawUrl === '' || strlen($rawUrl) > 2048 || !filter_var($rawUrl, FILTER_VALIDATE_URL)) {
            return $this->makeRedirect($request, url('/'))->with('error', 'Invalid destination URL.');
        }

        $scheme = strtolower((string) parse_url($rawUrl, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true)) {
            return $this->makeRedirect($request, url('/'))->with('error', 'Invalid destination URL.');
        }

        $publisher = $pubCode !== ''
            ? User::where('referral_code', $pubCode)->first()
            : null;

        if (!$publisher || in_array($publisher->status, ['banned', 'deactivated'], true)) {
            return $this->makeRedirect($request, $rawUrl);
        }

        // Never double-wrap MRShort's own domains
        $targetHost = strtolower(preg_replace('/^www\./i', '', (string) parse_url($rawUrl, PHP_URL_HOST)));
        $ownHosts = array_filter([
            strtolower(preg_replace('/^www\./i', '', (string) parse_url(config('app.url'), PHP_URL_HOST))),
            strtolower(preg_replace('/^www\./i', '', (string) $request->getHost())),
        ]);
        try {
            $activeShortHosts = Domain::where('is_active', true)
                ->pluck('domain')
                ->map(fn ($d) => strtolower(preg_replace('/^www\./i', '', trim((string) $d))))
                ->filter()
                ->all();
            $ownHosts = array_unique(array_merge($ownHosts, $activeShortHosts));
        } catch (\Throwable $e) {}

        if ($targetHost !== '' && in_array($targetHost, $ownHosts, true)) {
            return $this->makeRedirect($request, $rawUrl);
        }

        $validator = app(\App\Services\LinkValidationService::class);
        if (!empty($validator->validate($rawUrl))) {
            return $this->makeRedirect($request, $rawUrl);
        }

        if (method_exists($validator, 'checkUrlSafety')) {
            if (!empty($validator->checkUrlSafety($rawUrl))) {
                return $this->makeRedirect($request, $rawUrl);
            }
        } elseif (setting('url_safety_enabled', false) && class_exists(\App\Services\UrlSafetyService::class)) {
            try {
                $safetyService = app(\App\Services\UrlSafetyService::class);
                if (method_exists($safetyService, 'isSafe') && !$safetyService->isSafe($rawUrl)) {
                    return $this->makeRedirect($request, $rawUrl);
                }
            } catch (\Throwable $e) {}
        }

        // Reuse existing short link for this publisher + URL so repeat clicks don't bloat DB
        $existing = Link::where('user_id', $publisher->id)
            ->where('original_url', $rawUrl)
            ->first();

        if (!$existing) {
            $code = Link::generateUniqueCode();

            $existing = Link::create([
                'user_id' => $publisher->id,
                'original_url' => $rawUrl,
                'code' => $code,
            ]);
        }

        if ($request->query('mode') === 'bookmarklet') {
            return view('user.tools.bookmarklet-result', [
                'link' => $existing,
                'shortUrl' => $existing->shortLink(),
                'originalUrl' => $rawUrl,
                'publisher' => $publisher,
            ]);
        }

        return $this->makeRedirect($request, $existing->shortLink());
    }
}
