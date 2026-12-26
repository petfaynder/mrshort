@props(['form' => null, 'theme' => 'auto'])

@php
    $captchaService = app(\App\Services\CaptchaService::class);

    $showCaptcha = false;

    if ($captchaService->isEnabled() && $captchaService->isConfigured()) {
        if ($form) {
            $formSettingKey = 'captcha_on_' . $form;
            $showCaptcha = filter_var(setting($formSettingKey, false), FILTER_VALIDATE_BOOLEAN);
        } else {
            $showCaptcha = true;
        }
    }
@endphp

@if($showCaptcha)
    {{-- Captcha Script --}}
    {!! $captchaService->getScript() !!}

    {{-- Captcha Widget --}}
    <div class="captcha-container my-4">
        {!! $captchaService->getWidget(['theme' => $theme, 'action' => $form ?? 'form']) !!}
    </div>
@endif
