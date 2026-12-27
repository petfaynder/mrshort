<?php

namespace App\Http\Controllers;

use App\Services\CaptchaService;
use App\Services\EmailService;
use App\Services\Seo\SeoLocaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function show(): View
    {
        return view('pages.contact');
    }

    public function submit(Request $request): RedirectResponse
    {
        $rateKey = 'contact-form:' . $request->ip();

        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $seconds = RateLimiter::availableIn($rateKey);

            return back()
                ->withInput()
                ->withErrors([
                    'email' => "Too many messages submitted. Please wait {$seconds} seconds before trying again.",
                ]);
        }

        $captchaService = app(CaptchaService::class);
        if ($captchaService->shouldShow('contact')) {
            $tokenField = $captchaService->getTokenFieldName();
            $token = $request->input($tokenField);

            if (!$captchaService->verify($token, $request->ip())) {
                return back()
                    ->withInput()
                    ->withErrors(['captcha' => 'Captcha verification failed. Please try again.']);
            }
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'subject' => ['required', 'string', 'in:general,payouts,advertising,technical,abuse'],
            'message' => ['required', 'string', 'min:15', 'max:4000'],
        ]);

        RateLimiter::hit($rateKey, 600);

        Log::info('Public contact inquiry received', [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'subject' => $validated['subject'],
            'ip' => $request->ip(),
        ]);

        try {
            $admins = \App\Models\User::where('is_admin', true)->where('status', 'active')->get();
            if ($admins->isNotEmpty()) {
                \Filament\Notifications\Notification::make()
                    ->title('Yeni İletişim Mesajı: ' . ucfirst($validated['subject']))
                    ->body("{$validated['name']} ({$validated['email']}): " . \Illuminate\Support\Str::limit($validated['message'], 140))
                    ->info()
                    ->sendToDatabase($admins);
            }
        } catch (\Throwable $e) {
            // Non-blocking
        }

        try {
            EmailService::sendAdminNotification('contact_message', [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'subject' => $validated['subject'],
                'message' => $validated['message'],
                'submitted_at' => now()->format('M d, Y H:i'),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Contact notification email could not be dispatched', [
                'error' => $e->getMessage(),
            ]);
        }

        $redirectUrl = app(SeoLocaleService::class)->localizedUrl('contact');

        return redirect()->to($redirectUrl)
            ->with('success', 'Thank you! Your message has been received. Our support team will reply within 24 hours.');
    }
}
