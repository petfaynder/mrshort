@props(['form' => null, 'theme' => 'auto'])

@php
    $captchaService = app(\App\Services\CaptchaService::class);
    $showCaptcha = $captchaService->shouldShow($form);
@endphp

@if($showCaptcha)
    {{-- Captcha Script --}}
    {!! $captchaService->getScript() !!}

    {{-- Captcha Widget --}}
    <div class="captcha-container my-4">
        {!! $captchaService->getWidget(['theme' => $theme, 'action' => $form ?? 'form']) !!}
    </div>
@endif
