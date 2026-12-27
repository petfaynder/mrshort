@php
    $siteName = setting('site_name') ?: (config('app.name') && config('app.name') !== 'Laravel' ? config('app.name') : 'MRShort');
@endphp
<!DOCTYPE html>
<html class="dark" lang="en">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <meta name="robots" content="noindex, nofollow"/>
    <title>Forgot Password - {{ $siteName }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ setting('favicon_url') ?: asset('favicon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com" rel="preconnect"/>
    <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect"/>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet"/>
    <style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        .spinner {
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-top: 2px solid #fff;
            border-radius: 50%;
            width: 16px;
            height: 16px;
            display: inline-block;
            animation: spin 1s linear infinite;
        }
    </style>
    {!! setting('front_head_code', '') !!}
</head>
<body class="font-display">
<div class="relative flex min-h-screen w-full flex-col bg-background-light dark:bg-background-dark group/design-root overflow-x-hidden">
<div class="flex flex-1">
<div class="flex w-full flex-col md:flex-row">
<div class="flex w-full flex-col items-center justify-center bg-[#f5f7f8] p-6 dark:bg-[#101922] md:w-1/2">
<div class="flex w-full max-w-sm flex-col justify-center">
<header class="mb-10 flex w-full items-center">
    <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5 group">
        <x-application-logo class="w-8 h-8 transition-transform duration-300 group-hover:scale-105" />
        <span class="text-2xl font-bold bg-clip-text text-transparent bg-gradient-to-r from-[#00bfff] to-[#ff00ff] tracking-tight" style="font-family: 'Space Grotesk', sans-serif;">{{ $siteName }}</span>
    </a>
</header>
<div class="mb-8 flex flex-col gap-2">
    <h1 class="text-3xl font-bold leading-tight tracking-[-0.033em] text-[#101922] dark:text-white md:text-4xl">Reset Your Password</h1>
    <p class="text-base font-normal leading-normal text-gray-600 dark:text-[#90adcb]">Enter the email address associated with your account, and we'll send you a link to reset your password.</p>
</div>

@if (session('status'))
    <div class="mb-4 items-center gap-3 rounded-lg border border-primary/50 bg-primary/10 p-3 text-sm text-primary dark:text-blue-400 flex">
        <span class="material-symbols-outlined">check_circle</span>
        <p>{{ session('status') }}</p>
    </div>
@endif

@if (session('error'))
    <div class="mb-4 items-center gap-3 rounded-lg border border-danger/50 bg-danger/10 p-3 text-sm text-danger dark:text-red-400 flex">
        <span class="material-symbols-outlined">error</span>
        <p>{{ session('error') }}</p>
    </div>
@endif

@if ($errors->any())
    <div class="mb-4 items-center gap-3 rounded-lg border border-danger/50 bg-danger/10 p-3 text-sm text-danger dark:text-red-400 flex">
        <span class="material-symbols-outlined">error</span>
        <p>Please fix the errors below to continue.</p>
    </div>
@endif

<form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-6">
    @csrf
    <label class="flex flex-col">
        <span class="pb-2 text-sm font-medium leading-normal text-[#101922] dark:text-white">Email Address</span>
        <div class="relative w-full">
            <input name="email" class="form-input h-12 w-full min-w-0 flex-1 resize-none overflow-hidden rounded-lg border {{ $errors->has('email') ? 'border-danger bg-danger/10 pr-10' : 'border-gray-300 bg-white dark:border-[#314d68] dark:bg-[#182634]' }} p-3 text-base font-normal leading-normal text-gray-900 placeholder:text-gray-400 focus:border-primary focus:outline-0 focus:ring-2 focus:ring-primary/50 dark:text-white dark:placeholder:text-[#90adcb] dark:focus:border-primary" placeholder="e.g., yourname@email.com" type="email" value="{{ old('email') }}" required autofocus/>
            @if ($errors->has('email'))
                <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-danger pointer-events-none">error</span>
            @endif
        </div>
    </label>
    @if ($errors->has('email'))
        <p class="flex items-center gap-1.5 -mt-3 text-sm text-danger dark:text-red-400">
            <span class="material-symbols-outlined text-base">arrow_right_alt</span>
            <span>{{ $errors->first('email') }}</span>
        </p>
    @endif

    @if(app(\App\Services\CaptchaService::class)->shouldShow('forgot_password'))
    <div>
        <x-captcha form="forgot_password" />
        @error('captcha')
            <p class="flex items-center gap-1.5 mt-1.5 text-sm text-red-500">
                <span class="material-symbols-outlined text-base">error</span>
                <span>{{ $message }}</span>
            </p>
        @enderror
    </div>
    @endif

    <button type="submit" class="flex h-12 min-w-[84px] cursor-pointer items-center justify-center overflow-hidden rounded-lg bg-primary px-5 text-base font-bold leading-normal tracking-[0.015em] text-white transition-colors hover:bg-primary/90">
        <span class="truncate">Send Reset Link</span>
    </button>
</form>
<p class="mt-8 text-center text-sm font-normal leading-normal text-gray-600 dark:text-[#90adcb]">Remember your password? <a class="font-medium text-primary underline-offset-2 hover:underline" href="{{ route('login') }}">Log In</a></p>
</div>
</div>
<div class="relative hidden w-1/2 flex-col items-center justify-center overflow-hidden bg-[#101922] p-10 md:flex">
<div class="absolute inset-0 bg-gradient-to-br from-primary/10 via-background-dark to-background-dark"></div>
<div class="absolute inset-0 z-0 opacity-20 [mask-image:radial-gradient(ellipse_at_center,black,transparent_70%)]">
<svg aria-hidden="true" class="absolute inset-0 h-full w-full">
<defs>
<pattern height="64" id="grid-pattern" patternUnits="userSpaceOnUse" width="64" x="50%" y="50%">
<path d="M64 0H0V64" fill="none" stroke="currentColor" stroke-width="0.5"></path>
</pattern>
</defs>
<rect class="text-primary/30" fill="url(#grid-pattern)" height="100%" width="100%"></rect>
</svg>
</div>
<div class="relative z-10 flex flex-col items-center text-center">
<div class="relative mb-8 flex h-56 w-56 items-center justify-center">
<div class="absolute inset-0 animate-[spin_20s_linear_infinite] rounded-full border border-dashed border-primary/20"></div>
<div class="absolute inset-4 animate-[spin_25s_linear_infinite_reverse] rounded-full border border-dashed border-primary/30"></div>
<div class="absolute inset-8 animate-[spin_30s_linear_infinite] rounded-full border border-dashed border-primary/40"></div>
<div class="animate-float-1 absolute flex h-40 w-40 items-center justify-center rounded-full bg-primary/10 backdrop-blur-sm">
<span class="material-symbols-outlined text-7xl text-primary opacity-80">lock_reset</span>
</div>
</div>
<h2 class="text-3xl font-bold text-white">Secure Password Recovery</h2>
<p class="mt-2 max-w-sm text-base text-[#90adcb]">We're guiding your access back. A secure link is on its way to your inbox.</p>
</div>
<div class="absolute -bottom-10 -left-10 z-10 size-32 rounded-full bg-primary/20 blur-3xl animate-float-2"></div>
<div class="absolute -right-16 top-16 z-10 size-40 rounded-full bg-primary/10 blur-3xl animate-float-3"></div>
</div>
</div>
</div>
</div>

<script>
    function restoreSubmitButtons() {
        document.querySelectorAll('form button[type="submit"]').forEach(function (btn) {
            btn.disabled = false;
            if (btn.dataset.originalHtml) {
                btn.innerHTML = btn.dataset.originalHtml;
            }
        });
    }

    window.addEventListener('pageshow', restoreSubmitButtons);

    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function() {
                const submitButton = form.querySelector('button[type="submit"]');
                if (submitButton) {
                    if (!submitButton.dataset.originalHtml) {
                        submitButton.dataset.originalHtml = submitButton.innerHTML;
                    }
                    submitButton.disabled = true;
                    submitButton.innerHTML = '<span class="spinner"></span><span class="ml-2">Processing...</span>';
                }
            });
        });
    });
</script>
{!! setting('footer_code', '') !!}
</body>
</html>
