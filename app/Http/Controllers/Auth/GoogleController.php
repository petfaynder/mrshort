<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\VipLevel;
use App\Services\AuditService;
use App\Services\EmailService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    /**
     * Redirect to Google's OAuth page.
     */
    public function redirectToGoogle(): RedirectResponse
    {
        if (!filled(config('services.google.client_id')) || !filled(config('services.google.client_secret'))) {
            return redirect()->route('login')
                ->with('error', 'Google sign-in is not configured at the moment. Please use email and password.');
        }

        return Socialite::driver('google')->redirect();
    }

    /**
     * Handle the callback from Google.
     */
    public function handleGoogleCallback(): RedirectResponse
    {
        if (!filled(config('services.google.client_id')) || !filled(config('services.google.client_secret'))) {
            return redirect()->route('login')
                ->with('error', 'Google sign-in is not configured at the moment. Please use email and password.');
        }

        try {
            $googleUser = Socialite::driver('google')->user();

            $user = User::where('google_id', $googleUser->getId())
                ->orWhere('email', $googleUser->getEmail())
                ->first();

            if ($user) {
                $isBanned = ($user->status ?? null) === 'banned'
                    || (bool) ($user->is_banned ?? false)
                    || !empty($user->banned_at);

                if ($isBanned) {
                    return redirect()->route('login')
                        ->with('error', 'Your account has been suspended. Please contact support.');
                }

                $dirty = false;
                if (!$user->google_id) {
                    $user->google_id = $googleUser->getId();
                    $dirty = true;
                }
                if (!$user->avatar && $googleUser->getAvatar()) {
                    $user->avatar = $googleUser->getAvatar();
                    $dirty = true;
                }
                if ($dirty) {
                    $user->save();
                }

                Auth::login($user, true);
                AuditService::logLogin($user->id, $user->email);

                return redirect()->route('dashboard');
            }

            if (setting('close_registration', false)) {
                return redirect()->route('login')
                    ->with('error', 'New account registration is currently closed.');
            }

            // Attribution from captured session or 30-day cookie
            $referrer = null;
            $incomingReferralCode = (request()->hasSession() ? session('referral_code') : null)
                ?: request()->cookie('mrshort_ref');

            if (is_string($incomingReferralCode) && trim($incomingReferralCode) !== '') {
                $referrer = User::where('referral_code', trim($incomingReferralCode))->first();
            }

            $referralCode = Str::random(8);
            while (User::where('referral_code', $referralCode)->exists()) {
                $referralCode = Str::random(8);
            }

            $signupBonus = (float) setting('signup_bonus', 0);
            $fullName = trim((string) ($googleUser->getName() ?: explode('@', (string) $googleUser->getEmail())[0]));
            $nameParts = preg_split('/\s+/', $fullName, 2);
            $firstName = $nameParts[0] ?: 'Publisher';
            $lastName = $nameParts[1] ?? '';

            $user = new User();
            $user->name = $fullName ?: $firstName;
            $user->first_name = $firstName;
            $user->last_name = $lastName;
            $user->email = $googleUser->getEmail();
            $user->google_id = $googleUser->getId();
            $user->avatar = $googleUser->getAvatar();
            $user->password = Hash::make(Str::random(32));
            $user->email_verified_at = now();
            $user->referred_by_user_id = $referrer?->id;
            $user->referral_code = $referralCode;
            $user->link_earnings = $signupBonus;
            $user->register_ip = request()->ip();

            if (Schema::hasTable('vip_levels') && Schema::hasColumn('users', 'vip_level_id')) {
                $defaultVipId = VipLevel::orderBy('min_earnings')->value('id');
                if ($defaultVipId) {
                    $user->vip_level_id = $defaultVipId;
                }
            }

            $user->save();

            if (request()->hasSession()) {
                request()->session()->forget('referral_code');
            }
            Cookie::queue(Cookie::forget('mrshort_ref'));

            event(new Registered($user));

            try {
                EmailService::sendWelcomeEmail($user);
                EmailService::sendAdminNotification('new_user', [
                    'name' => $user->name,
                    'email' => $user->email,
                    'registered_at' => $user->created_at->format('M d, Y H:i'),
                ]);
            } catch (\Throwable $mailException) {
                Log::warning('Google signup email dispatch failed', ['error' => $mailException->getMessage()]);
            }

            Auth::login($user, true);
            AuditService::logLogin($user->id, $user->email);

            return redirect()->route('dashboard');
        } catch (\Exception $e) {
            Log::error('Google OAuth Error: ' . $e->getMessage());

            return redirect()->route('login')
                ->with('error', 'Google authentication failed. Please try again or sign in with your email.');
        }
    }
}
