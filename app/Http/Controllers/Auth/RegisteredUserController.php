<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;
use Illuminate\Support\Str;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        // Check if registration is closed
        if (setting('close_registration', false)) {
            return redirect()->route('login')
                ->with('error', 'Registration is currently closed.');
        }
        
        // Verify captcha if enabled and configured for register form
        $captchaService = app(\App\Services\CaptchaService::class);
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
        
        // Get reserved usernames from settings
        $reservedUsernames = array_filter(array_map('trim', explode(',', setting('reserved_usernames', ''))));
        
        $request->validate([
            'first_name' => ['required', 'string', 'max:255', function ($attribute, $value, $fail) use ($reservedUsernames) {
                if (in_array(strtolower($value), array_map('strtolower', $reservedUsernames))) {
                    $fail('This name is not allowed.');
                }
            }],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::min(8)],
            'terms' => ['sometimes', 'accepted'],
            'referral_code' => ['nullable', 'string', 'exists:users,referral_code'],
            'ref' => ['nullable', 'string', 'exists:users,referral_code'],
        ]);

        // Find the referrer user if a referral code is provided
        $referrer = null;
        $incomingReferralCode = $request->filled('referral_code') ? $request->referral_code : ($request->filled('ref') ? $request->ref : null);
        
        if ($incomingReferralCode) {
            $referrer = User::where('referral_code', $incomingReferralCode)->first();
        }

        // Generate a unique referral code for the new user
        $newUserReferralCode = Str::random(8);
        while (User::where('referral_code', $newUserReferralCode)->exists()) {
            $newUserReferralCode = Str::random(8);
        }
        
        // Get signup bonus from settings
        $signupBonus = (float) setting('signup_bonus', 0);

        $user = User::create([
            'name' => trim($request->first_name . ' ' . $request->last_name),
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'referred_by_user_id' => $referrer ? $referrer->id : null,
            'referral_code' => $newUserReferralCode,
            'link_earnings' => $signupBonus,
            'register_ip' => $request->ip(),
        ]);

        event(new Registered($user));
        \App\Services\AuditService::logLogin($user->id, $user->email);

        // Send welcome email to user
        \App\Services\EmailService::sendWelcomeEmail($user);
        
        // Send admin notification about new user
        \App\Services\EmailService::sendAdminNotification('new_user', [
            'name' => $user->name,
            'email' => $user->email,
            'registered_at' => $user->created_at->format('M d, Y H:i'),
        ]);

        Auth::login($user);

        return redirect(route('dashboard', absolute: false))->with('status', 'Successfully registered! Welcome to our platform.');
    }
}
