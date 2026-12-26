<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CaptchaService
{
    /**
     * Resolve active provider (defaults to Cloudflare Turnstile).
     */
    public function getProvider(): string
    {
        return (string) (setting('captcha_provider', 'turnstile') ?: 'turnstile');
    }

    /**
     * Resolve site key from Site Settings with Turnstile config/env fallback.
     */
    public function getSiteKey(): string
    {
        $siteKey = trim((string) setting('captcha_site_key', ''));

        if ($siteKey === '' && $this->getProvider() === 'turnstile') {
            $siteKey = trim((string) config('services.turnstile.site_key', ''));
        }

        return $siteKey;
    }

    /**
     * Resolve secret key from Site Settings with Turnstile config/env fallback.
     */
    public function getSecretKey(): string
    {
        $secretKey = trim((string) setting('captcha_secret_key', ''));

        if ($secretKey === '' && $this->getProvider() === 'turnstile') {
            $secretKey = trim((string) config('services.turnstile.secret_key', ''));
        }

        return $secretKey;
    }

    /**
     * Whether captcha is enabled globally AND has valid site/secret keys configured.
     */
    public function isConfigured(): bool
    {
        return $this->getSiteKey() !== '' && $this->getSecretKey() !== '';
    }

    /**
     * Whether captcha is enabled globally.
     */
    public function isEnabled(): bool
    {
        return filter_var(setting('captcha_enabled', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Determine whether captcha should be displayed and enforced for a given form
     * (e.g. 'login', 'register', 'forgot_password', 'contact', 'home_shortener', 'shortlink').
     */
    public function shouldShow(?string $form = null): bool
    {
        if (!$this->isEnabled() || !$this->isConfigured()) {
            return false;
        }

        if ($form === null || $form === '') {
            return true;
        }

        $defaults = [
            'register' => true,
            'forgot_password' => true,
            'contact' => true,
            'shortlink' => true,
            'login' => false,
            'home_shortener' => false,
        ];

        return filter_var(
            setting('captcha_on_' . $form, $defaults[$form] ?? false),
            FILTER_VALIDATE_BOOLEAN
        );
    }

    /**
     * Determine if captcha verification is actively required for a shortlink transition flow.
     */
    public function isShortlinkCaptchaEnabled(): bool
    {
        if (!$this->isEnabled()) {
            return false;
        }

        $onShortlink = filter_var(setting('captcha_on_shortlink', false), FILTER_VALIDATE_BOOLEAN);

        return $onShortlink && $this->isConfigured();
    }

    /**
     * Determine if a visitor still needs to pass captcha for the given link code.
     */
    public function requiresShortlinkVerification(string $linkCode): bool
    {
        if (!$this->isShortlinkCaptchaEnabled()) {
            return false;
        }

        return !session()->get('captcha_verified_' . $linkCode, false);
    }

    /**
     * Verify captcha response token with the configured provider.
     */
    public function verify(?string $token, ?string $remoteIp = null): bool
    {
        if (!$this->isEnabled()) {
            return true;
        }

        // Bypass on local dev (never bypass in PHPUnit tests so verification can be tested)
        if (
            !app()->runningUnitTests()
            && (app()->environment('local', 'development')
                || in_array(request()->getHost(), ['localhost', '127.0.0.1'], true))
        ) {
            Log::info('Captcha bypassed for local environment');
            return true;
        }

        $provider = $this->getProvider();
        $secretKey = $this->getSecretKey();

        if ($secretKey === '') {
            Log::warning('Captcha secret key not configured; skipping verification.');
            return true;
        }

        if (empty($token)) {
            return false;
        }

        $ip = $remoteIp ?: request()->header('CF-Connecting-IP') ?: request()->ip();

        return match ($provider) {
            'turnstile' => $this->verifyTurnstile($token, $secretKey, $ip),
            'recaptcha_v2', 'recaptcha_v2_invisible' => $this->verifyRecaptchaV2($token, $secretKey, $ip),
            'recaptcha_v3' => $this->verifyRecaptchaV3($token, $secretKey, $ip),
            'hcaptcha' => $this->verifyHCaptcha($token, $secretKey, $ip),
            default => true,
        };
    }

    /**
     * Get captcha HTML script for form/interstitial page.
     */
    public function getScript(): string
    {
        if (!$this->isEnabled()) {
            return '';
        }

        $provider = $this->getProvider();
        $siteKey = $this->getSiteKey();

        if ($siteKey === '') {
            return '';
        }

        return match ($provider) {
            'turnstile' => $this->getTurnstileScript(),
            'recaptcha_v2' => $this->getRecaptchaV2Script(),
            'recaptcha_v2_invisible' => $this->getRecaptchaV2InvisibleScript(),
            'recaptcha_v3' => $this->getRecaptchaV3Script($siteKey),
            'hcaptcha' => $this->getHCaptchaScript(),
            default => '',
        };
    }

    /**
     * Get captcha widget HTML with optional theme/callback/action attributes.
     *
     * @param  array{theme?: string, size?: string, action?: string, callback?: string, expired_callback?: string, error_callback?: string}  $options
     */
    public function getWidget(array $options = []): string
    {
        if (!$this->isEnabled()) {
            return '';
        }

        $provider = $this->getProvider();
        $siteKey = $this->getSiteKey();

        if ($siteKey === '') {
            return '';
        }

        $escapedKey = e($siteKey);

        if ($provider === 'turnstile') {
            $theme = $options['theme'] ?? (string) setting('captcha_turnstile_theme', config('services.turnstile.theme', 'auto'));
            if (!in_array($theme, ['auto', 'light', 'dark'], true)) {
                $theme = 'auto';
            }

            $attrs = [
                'class="cf-turnstile"',
                'data-sitekey="' . $escapedKey . '"',
                'data-theme="' . e($theme) . '"',
            ];

            if (!empty($options['size'])) {
                $attrs[] = 'data-size="' . e($options['size']) . '"';
            }
            if (!empty($options['action'])) {
                $attrs[] = 'data-action="' . e($options['action']) . '"';
            }
            if (!empty($options['callback'])) {
                $attrs[] = 'data-callback="' . e($options['callback']) . '"';
            }
            if (!empty($options['expired_callback'])) {
                $attrs[] = 'data-expired-callback="' . e($options['expired_callback']) . '"';
            }
            if (!empty($options['error_callback'])) {
                $attrs[] = 'data-error-callback="' . e($options['error_callback']) . '"';
            }

            return '<div ' . implode(' ', $attrs) . '></div>';
        }

        return match ($provider) {
            'recaptcha_v2' => '<div class="g-recaptcha" data-sitekey="' . $escapedKey . '"'
                . (!empty($options['theme']) && in_array($options['theme'], ['light', 'dark'], true) ? ' data-theme="' . e($options['theme']) . '"' : '')
                . (!empty($options['callback']) ? ' data-callback="' . e($options['callback']) . '"' : '')
                . '></div>',
            'recaptcha_v2_invisible' => '<div class="g-recaptcha" data-sitekey="' . $escapedKey . '" data-size="invisible"></div>',
            'recaptcha_v3' => '<input type="hidden" name="g-recaptcha-response" id="g-recaptcha-response">',
            'hcaptcha' => '<div class="h-captcha" data-sitekey="' . $escapedKey . '"'
                . (!empty($options['theme']) && in_array($options['theme'], ['light', 'dark'], true) ? ' data-theme="' . e($options['theme']) . '"' : '')
                . (!empty($options['callback']) ? ' data-callback="' . e($options['callback']) . '"' : '')
                . '></div>',
            default => '',
        };
    }

    /**
     * Get token field name based on provider.
     */
    public function getTokenFieldName(): string
    {
        return match ($this->getProvider()) {
            'turnstile' => 'cf-turnstile-response',
            'recaptcha_v2', 'recaptcha_v2_invisible', 'recaptcha_v3' => 'g-recaptcha-response',
            'hcaptcha' => 'h-captcha-response',
            default => 'captcha_token',
        };
    }

    protected function verifyTurnstile(string $token, string $secretKey, ?string $remoteIp = null): bool
    {
        try {
            $payload = [
                'secret' => $secretKey,
                'response' => $token,
                'idempotency_key' => (string) Str::uuid(),
            ];

            if (!empty($remoteIp)) {
                $payload['remoteip'] = $remoteIp;
            }

            $response = Http::asForm()
                ->timeout(10)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', $payload);

            $data = $response->json();
            $success = (bool) ($data['success'] ?? false);

            if (!$success) {
                Log::warning('Cloudflare Turnstile verification rejected', [
                    'error_codes' => $data['error-codes'] ?? [],
                    'hostname' => $data['hostname'] ?? null,
                    'ip' => $remoteIp,
                ]);
            }

            return $success;
        } catch (\Throwable $e) {
            Log::error('Turnstile verification failed: ' . $e->getMessage());
            return false;
        }
    }

    protected function verifyRecaptchaV2(string $token, string $secretKey, ?string $remoteIp = null): bool
    {
        try {
            $payload = [
                'secret' => $secretKey,
                'response' => $token,
            ];
            if (!empty($remoteIp)) {
                $payload['remoteip'] = $remoteIp;
            }

            $response = Http::asForm()
                ->timeout(10)
                ->post('https://www.google.com/recaptcha/api/siteverify', $payload);

            $data = $response->json();
            return (bool) ($data['success'] ?? false);
        } catch (\Throwable $e) {
            Log::error('reCAPTCHA v2 verification failed: ' . $e->getMessage());
            return false;
        }
    }

    protected function verifyRecaptchaV3(string $token, string $secretKey, ?string $remoteIp = null): bool
    {
        try {
            $payload = [
                'secret' => $secretKey,
                'response' => $token,
            ];
            if (!empty($remoteIp)) {
                $payload['remoteip'] = $remoteIp;
            }

            $response = Http::asForm()
                ->timeout(10)
                ->post('https://www.google.com/recaptcha/api/siteverify', $payload);

            $data = $response->json();

            if (!($data['success'] ?? false)) {
                return false;
            }

            $minScore = (float) setting('captcha_v3_min_score', 0.5);
            return ($data['score'] ?? 0) >= $minScore;
        } catch (\Throwable $e) {
            Log::error('reCAPTCHA v3 verification failed: ' . $e->getMessage());
            return false;
        }
    }

    protected function verifyHCaptcha(string $token, string $secretKey, ?string $remoteIp = null): bool
    {
        try {
            $payload = [
                'secret' => $secretKey,
                'response' => $token,
            ];
            if (!empty($remoteIp)) {
                $payload['remoteip'] = $remoteIp;
            }

            $response = Http::asForm()
                ->timeout(10)
                ->post('https://hcaptcha.com/siteverify', $payload);

            $data = $response->json();
            return (bool) ($data['success'] ?? false);
        } catch (\Throwable $e) {
            Log::error('hCaptcha verification failed: ' . $e->getMessage());
            return false;
        }
    }

    protected function getTurnstileScript(): string
    {
        return '<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>';
    }

    protected function getRecaptchaV2Script(): string
    {
        return '<script src="https://www.google.com/recaptcha/api.js" async defer></script>';
    }

    protected function getRecaptchaV2InvisibleScript(): string
    {
        return '<script src="https://www.google.com/recaptcha/api.js" async defer></script>';
    }

    protected function getRecaptchaV3Script(string $siteKey): string
    {
        $escapedKey = e($siteKey);
        return '<script src="https://www.google.com/recaptcha/api.js?render=' . $escapedKey . '"></script>
<script>
grecaptcha.ready(function() {
    grecaptcha.execute("' . $escapedKey . '", {action: "submit"}).then(function(token) {
        var el = document.getElementById("g-recaptcha-response");
        if (el) el.value = token;
    });
});
</script>';
    }

    protected function getHCaptchaScript(): string
    {
        return '<script src="https://js.hcaptcha.com/1/api.js" async defer></script>';
    }
}
