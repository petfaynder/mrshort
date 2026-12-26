<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\VipLevel;
use App\Services\AuditService;
use App\Services\CaptchaService;
use App\Services\EmailService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(Request $request): View
    {
        if ($request->filled('ref') || $request->filled('referral_code')) {
            $raw = (string) ($request->input('ref') ?: $request->input('referral_code'));
            $clean = substr((string) preg_replace('/[^A-Za-z0-9_-]/', '', trim($raw)), 0, 32);
            if ($clean !== '') {
                if ($request->hasSession()) {
                    $request->session()->put('referral_code', $clean);
                }
                Cookie::queue(Cookie::make('mrshort_ref', $clean, 60 * 24 * 30));
            }
        }

        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        if (setting('close_registration', false)) {
            return redirect()->route('login')
                ->with('error', 'Registration is currently closed.');
        }

        $captchaService = app(CaptchaService::class);
        if ($captchaService->shouldShow('register')) {
            $tokenField = $captchaService->getTokenFieldName();
            $token = $request->input($tokenField);

            if (!$captchaService->verify($token, $request->ip())) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['captcha' => 'Captcha verification failed. Please try again.']);
            }
        }

        // Support single 'name' payload fallback when first_name / last_name are not explicitly sent
        if (!$request->filled('first_name') && $request->filled('name')) {
            $parts = preg_split('/\s+/', trim((string) $request->input('name')), 2);
            $request->merge([
                'first_name' => $parts[0] ?? '',
                'last_name' => $parts[1] ?? ($parts[0] ?? ''),
            ]);
        }

        $reservedUsernames = array_filter(array_map('trim', explode(',', setting('reserved_usernames', ''))));

        $request->validate([
            'first_name' => ['required', 'string', 'max:255', function ($attribute, $value, $fail) use ($reservedUsernames) {
                if (in_array(strtolower($value), array_map('strtolower', $reservedUsernames), true)) {
                    $fail('This name is not allowed.');
                }
            }],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'password' => ['required', 'confirmed', Rules\Password::min(8)],
            'terms' => ['sometimes', 'accepted'],
            'referral_code' => ['nullable', 'string', 'max:32'],
            'ref' => ['nullable', 'string', 'max:32'],
        ]);

        // Resolve referral code from form input, query string, session, or 30-day cookie (gracefully ignoring typos)
        $referrer = null;
        $incomingReferralCode = $request->input('referral_code')
            ?: $request->input('ref')
            ?: ($request->hasSession() ? $request->session()->get('referral_code') : null)
            ?: $request->cookie('mrshort_ref');

        if (is_string($incomingReferralCode) && trim($incomingReferralCode) !== '') {
            $referrer = User::where('referral_code', trim($incomingReferralCode))->first();
        }

        $newUserReferralCode = Str::random(8);
        while (User::where('referral_code', $newUserReferralCode)->exists()) {
            $newUserReferralCode = Str::random(8);
        }

        $signupBonus = (float) setting('signup_bonus', 0);

        $user = User::create([
            'name' => trim($request->first_name . ' ' . $request->last_name),
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'referred_by_user_id' => $referrer?->id,
            'referral_code' => $newUserReferralCode,
            'link_earnings' => $signupBonus,
            'register_ip' => $request->ip(),
        ]);

        // Assign default Bronze VIP level if vip_levels table is available
        if (Schema::hasTable('vip_levels') && Schema::hasColumn('users', 'vip_level_id')) {
            $defaultVipId = VipLevel::orderBy('min_earnings')->value('id');
            if ($defaultVipId && !$user->vip_level_id) {
                $user->vip_level_id = $defaultVipId;
                $user->save();
            }
        }

        if ($request->hasSession()) {
            $request->session()->forget('referral_code');
        }
        Cookie::queue(Cookie::forget('mrshort_ref'));

        event(new Registered($user));
        AuditService::logLogin($user->id, $user->email);

        try {
            EmailService::sendWelcomeEmail($user);
            EmailService::sendAdminNotification('new_user', [
                'name' => $user->name,
                'email' => $user->email,
                'registered_at' => $user->created_at->format('M d, Y H:i'),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Post-registration email notification failed', ['error' => $e->getMessage()]);
        }

        Auth::login($user);

        return redirect(route('dashboard', absolute: false))
            ->with('status', 'Successfully registered! Welcome to our platform.');
    }
}
