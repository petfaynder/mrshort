@php
    $theme = $widgetTheme ?? 'auto';
    $resolvedIsFirstStep = isset($isFirstStep) ? (bool) $isFirstStep : (($stepNumber ?? 1) === ($firstStepNum ?? 1));
@endphp

@if($showCaptcha)
    <div id="mrshort-captcha-wrapper" style="margin:1.25rem 0 1.5rem;display:flex;flex-direction:column;align-items:center;gap:0.65rem;">
        <div style="display:flex;justify-content:center;width:100%;">
            {!! $captchaService->getWidget([
                'theme' => $theme,
                'action' => 'shortlink',
                'callback' => 'onMrShortCaptchaSuccess',
                'expired_callback' => 'onMrShortCaptchaExpired',
                'error_callback' => 'onMrShortCaptchaError',
            ]) !!}
        </div>
        <div id="mrshort-captcha-status"
             style="font-size:0.8rem;min-height:1.25rem;text-align:center;color:{{ session('captcha_error') ? '#f87171' : '#94a3b8' }};transition:color 150ms ease;">
            @if(session('captcha_error'))
                {{ session('captcha_error') }}
            @elseif($captchaService->getProvider() === 'turnstile')
                Verifying your browser with Cloudflare Turnstile...
            @else
                Please complete the security verification to continue.
            @endif
        </div>
    </div>
@elseif(!$resolvedIsFirstStep && $captchaService->isShortlinkCaptchaEnabled())
    <div style="margin:0.75rem 0 1.25rem;display:flex;justify-content:center;">
        <span style="display:inline-flex;align-items:center;gap:0.4rem;padding:0.35rem 0.85rem;border-radius:9999px;font-size:0.75rem;font-weight:600;color:#34d399;background:rgba(16,185,129,0.12);border:1px solid rgba(16,185,129,0.3);">
            ✓ Security Check Passed
        </span>
    </div>
@endif
