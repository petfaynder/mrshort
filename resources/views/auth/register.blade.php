@php
    $siteName = setting('site_name') ?: (config('app.name') && config('app.name') !== 'Laravel' ? config('app.name') : 'MRShort');
    $capturedRef = old('referral_code', request('referral_code', request('ref', session('referral_code', request()->cookie('mrshort_ref')))));
@endphp
<!DOCTYPE html>
<html class="dark" lang="en">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <meta name="robots" content="noindex, nofollow"/>
    <title>Sign Up - {{ $siteName }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ setting('favicon_url') ?: asset('favicon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300..700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet"/>
    <style>
        @keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
        .spinner {
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-top: 2px solid #fff;
            border-radius: 50%;
            width: 16px;
            height: 16px;
            display: inline-block;
            animation: spin 0.9s linear infinite;
        }
    </style>
    {!! setting('front_head_code', '') !!}
</head>
<body class="font-display">
<div class="relative flex h-auto min-h-screen w-full flex-col bg-background-light dark:bg-background-dark group/design-root overflow-x-hidden">
    <div class="flex flex-1 w-full">
        <div class="flex flex-col w-full lg:w-1/2 items-center justify-center px-6 py-5 sm:px-8 lg:py-6">
            <div class="flex flex-col max-w-md w-full gap-3.5 form-item-container">
                <div class="animate-form-item">
                    <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5 group">
                        <x-application-logo class="w-7 h-7 transition-transform duration-300 group-hover:scale-105" />
                        <span class="text-2xl font-bold bg-clip-text text-transparent bg-gradient-to-r from-[#00bfff] to-[#ff00ff] tracking-tight" style="font-family: 'Space Grotesk', sans-serif;">{{ $siteName }}</span>
                    </a>
                </div>
                <div class="animate-form-item">
                    <h1 class="text-black dark:text-white text-3xl font-black leading-tight tracking-[-0.03em]">Create Account</h1>
                    <p class="text-slate-500 dark:text-slate-400 text-sm mt-1">Join {{ $siteName }} free and start monetizing your links.</p>
                </div>
                <div class="flex flex-col sm:flex-row gap-3 w-full animate-form-item">
                    <a href="{{ route('auth.google') }}" class="flex-1 flex min-w-[84px] cursor-pointer items-center justify-center overflow-hidden rounded-lg h-10 px-5 border border-slate-300 bg-white text-slate-900 hover:bg-slate-50 dark:text-white dark:bg-slate-800 dark:border-slate-600 dark:hover:bg-slate-700 text-sm sm:text-base font-bold leading-normal tracking-[0.015em] transition-all duration-200 shadow-sm">
                        <svg class="w-5 h-5 mr-2.5 shrink-0" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
                            <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
                            <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/>
                            <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/>
                        </svg>
                        <span class="truncate">Continue with Google</span>
                    </a>
                </div>
                <div class="flex items-center gap-4 animate-form-item">
                    <hr class="w-full border-slate-200 dark:border-slate-700"/>
                    <p class="text-slate-500 dark:text-slate-400 text-xs font-normal uppercase tracking-wider text-center">Or</p>
                    <hr class="w-full border-slate-200 dark:border-slate-700"/>
                </div>

                @if (session('status'))
                    <div class="animate-form-item items-center gap-3 rounded-lg border border-primary/50 bg-primary/10 p-2.5 text-sm text-primary dark:text-blue-400 flex">
                        <span class="material-symbols-outlined text-lg">check_circle</span>
                        <p>{{ session('status') }}</p>
                    </div>
                @endif

                @if (session('error'))
                    <div class="animate-form-item items-center gap-3 rounded-lg border border-danger/50 bg-danger/10 p-2.5 text-sm text-danger dark:text-red-400 flex">
                        <span class="material-symbols-outlined text-lg">error</span>
                        <p>{{ session('error') }}</p>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="animate-form-item items-center gap-3 rounded-lg border border-danger/50 bg-danger/10 p-2.5 text-sm text-danger dark:text-red-400 flex">
                        <span class="material-symbols-outlined text-lg">error</span>
                        <p>Please fix the errors below to continue.</p>
                    </div>
                @endif

                <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-3">
                    @csrf
                    <input type="hidden" name="referral_code" value="{{ $capturedRef }}">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 w-full animate-form-item">
                        <!-- First Name -->
                        <div class="flex flex-col w-full">
                            <label class="flex flex-col w-full">
                                <span class="text-black dark:text-white text-xs sm:text-sm font-medium pb-1">First Name</span>
                                <div class="relative w-full">
                                    <input name="first_name" value="{{ old('first_name') }}" required autofocus autocomplete="given-name" class="form-input flex w-full min-w-0 flex-1 rounded-lg text-black dark:text-white focus:outline-0 focus:ring-2 focus:ring-primary/50 border {{ $errors->has('first_name') ? 'border-danger bg-danger/10 pr-9' : 'border-slate-200 dark:border-slate-700 bg-transparent dark:bg-transparent' }} h-10 placeholder:text-slate-400 dark:placeholder:text-slate-500 px-3.5 text-sm font-normal transition-all duration-200" placeholder="First name"/>
                                    @if ($errors->has('first_name'))
                                        <span class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 text-danger text-lg pointer-events-none">error</span>
                                    @endif
                                </div>
                            </label>
                            @if ($errors->has('first_name'))
                                <p class="flex items-center gap-1 mt-1 text-xs text-danger dark:text-red-400">
                                    <span>{{ $errors->first('first_name') }}</span>
                                </p>
                            @endif
                        </div>

                        <!-- Last Name -->
                        <div class="flex flex-col w-full">
                            <label class="flex flex-col w-full">
                                <span class="text-black dark:text-white text-xs sm:text-sm font-medium pb-1">Last Name</span>
                                <div class="relative w-full">
                                    <input name="last_name" value="{{ old('last_name') }}" required autocomplete="family-name" class="form-input flex w-full min-w-0 flex-1 rounded-lg text-black dark:text-white focus:outline-0 focus:ring-2 focus:ring-primary/50 border {{ $errors->has('last_name') ? 'border-danger bg-danger/10 pr-9' : 'border-slate-200 dark:border-slate-700 bg-transparent dark:bg-transparent' }} h-10 placeholder:text-slate-400 dark:placeholder:text-slate-500 px-3.5 text-sm font-normal transition-all duration-200" placeholder="Last name"/>
                                    @if ($errors->has('last_name'))
                                        <span class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 text-danger text-lg pointer-events-none">error</span>
                                    @endif
                                </div>
                            </label>
                            @if ($errors->has('last_name'))
                                <p class="flex items-center gap-1 mt-1 text-xs text-danger dark:text-red-400">
                                    <span>{{ $errors->first('last_name') }}</span>
                                </p>
                            @endif
                        </div>
                    </div>

                    <!-- Email -->
                    <div class="flex flex-col w-full animate-form-item">
                        <label class="flex flex-col w-full">
                            <span class="text-black dark:text-white text-xs sm:text-sm font-medium pb-1">Email</span>
                            <div class="relative w-full">
                                <input name="email" type="email" value="{{ old('email') }}" required autocomplete="username" class="form-input flex w-full min-w-0 flex-1 rounded-lg text-black dark:text-white focus:outline-0 focus:ring-2 focus:ring-primary/50 border {{ $errors->has('email') ? 'border-danger bg-danger/10 pr-10' : 'border-slate-200 dark:border-slate-700 bg-transparent dark:bg-transparent' }} h-10 placeholder:text-slate-400 dark:placeholder:text-slate-500 px-3.5 text-sm font-normal transition-all duration-200" placeholder="you@example.com"/>
                                @if ($errors->has('email'))
                                    <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-danger text-lg pointer-events-none">error</span>
                                @endif
                            </div>
                        </label>
                        @if ($errors->has('email'))
                            <p class="flex items-center gap-1 mt-1 text-xs text-danger dark:text-red-400">
                                <span>{{ $errors->first('email') }}</span>
                            </p>
                        @endif
                    </div>

                    <!-- Password & Confirm Password -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 w-full animate-form-item">
                        <div class="flex flex-col w-full">
                            <label for="register-password" class="text-black dark:text-white text-xs sm:text-sm font-medium pb-1">Password</label>
                            <div class="relative w-full">
                                <input id="register-password" name="password" type="password" required autocomplete="new-password" oninput="checkPasswordStrength(event)" class="form-input flex w-full min-w-0 flex-1 rounded-lg text-black dark:text-white focus:outline-0 focus:ring-2 focus:ring-primary/50 border {{ $errors->has('password') ? 'border-danger bg-danger/10 pr-16' : 'border-slate-200 dark:border-slate-700 bg-transparent dark:bg-transparent pr-10' }} h-10 placeholder:text-slate-400 dark:placeholder:text-slate-500 pl-3.5 text-sm font-normal transition-all duration-200" placeholder="Min. 8 characters"/>
                                <button type="button" aria-label="Toggle password visibility" class="material-symbols-outlined absolute {{ $errors->has('password') ? 'right-10' : 'right-2.5' }} top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 dark:hover:text-white text-lg cursor-pointer" id="register-password-toggle" onclick="toggleRegisterPassword()">visibility</button>
                                @if ($errors->has('password'))
                                    <span class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 text-danger text-lg pointer-events-none">error</span>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-col w-full">
                            <label for="register-password-confirm" class="text-black dark:text-white text-xs sm:text-sm font-medium pb-1">Confirm Password</label>
                            <div class="relative w-full">
                                <input id="register-password-confirm" name="password_confirmation" type="password" required autocomplete="new-password" class="form-input flex w-full min-w-0 flex-1 rounded-lg text-black dark:text-white focus:outline-0 focus:ring-2 focus:ring-primary/50 border {{ $errors->has('password_confirmation') ? 'border-danger bg-danger/10 pr-9' : 'border-slate-200 dark:border-slate-700 bg-transparent dark:bg-transparent' }} h-10 placeholder:text-slate-400 dark:placeholder:text-slate-500 px-3.5 text-sm font-normal transition-all duration-200" placeholder="Repeat password"/>
                                @if ($errors->has('password_confirmation'))
                                    <span class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 text-danger text-lg pointer-events-none">error</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div id="strength-bar-wrapper" class="hidden h-1 w-full bg-slate-200 dark:bg-slate-700 rounded-full overflow-hidden">
                        <div class="h-1 rounded-full transition-all duration-200" id="strength-bar"></div>
                    </div>

                    @if ($errors->has('password'))
                        <p class="flex items-center gap-1 -mt-1 text-xs text-danger dark:text-red-400">
                            <span>{{ $errors->first('password') }}</span>
                        </p>
                    @endif
                    @if ($errors->has('password_confirmation'))
                        <p class="flex items-center gap-1 -mt-1 text-xs text-danger dark:text-red-400">
                            <span>{{ $errors->first('password_confirmation') }}</span>
                        </p>
                    @endif

                    <div class="flex items-start gap-2.5 pt-0.5 animate-form-item">
                        <input class="mt-0.5 h-4 w-4 rounded border-slate-300 dark:border-slate-600 bg-slate-100 dark:bg-slate-800 text-primary focus:ring-primary/50" id="terms-checkbox" type="checkbox" name="terms" required/>
                        <label class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 leading-snug" for="terms-checkbox">
                            I agree to the <a class="text-primary hover:underline font-medium" href="{{ route('terms.of.service') }}">Terms of Service</a> and <a class="text-primary hover:underline font-medium" href="{{ route('privacy.policy') }}">Privacy Policy</a>.
                        </label>
                    </div>
                    @if ($errors->has('terms'))
                        <p class="text-xs text-danger dark:text-red-400">{{ $errors->first('terms') }}</p>
                    @endif

                    @if(app(\App\Services\CaptchaService::class)->shouldShow('register'))
                        <div class="animate-form-item">
                            <x-captcha form="register" />
                            @error('captcha')
                                <p class="flex items-center gap-1.5 mt-1 text-xs text-red-500">
                                    <span class="material-symbols-outlined text-sm">error</span>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    @endif

                    <button type="submit" class="flex min-w-[84px] w-full cursor-pointer items-center justify-center overflow-hidden rounded-lg h-11 px-5 bg-primary text-white text-base font-bold leading-normal tracking-[0.015em] hover:bg-primary/90 transition-all duration-200 animate-form-item">
                        <span class="truncate">Sign Up</span>
                    </button>
                </form>

                <p class="text-center text-sm text-slate-600 dark:text-slate-400 animate-form-item">
                    Already have an account? <a class="text-primary hover:underline font-medium" href="{{ route('login') }}">Log In</a>
                </p>
            </div>
        </div>
        <div class="hidden lg:flex w-1/2 bg-slate-900 items-center justify-center p-12 relative overflow-hidden">
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_center,_rgba(13,127,242,0.15)_0%,_transparent_50%)]"></div>
            <div class="z-10 flex flex-col items-center text-center w-full max-w-lg">
                <div class="relative w-full aspect-square max-w-sm">
                    <svg class="w-full h-full" fill="none" viewBox="0 0 300 300" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <radialGradient cx="50%" cy="50%" fx="50%" fy="50%" id="glow" r="50%">
                                <stop offset="0%" stop-color="#0d7ff2" stop-opacity="0.3"></stop>
                                <stop offset="70%" stop-color="#0d7ff2" stop-opacity="0"></stop>
                                <stop offset="100%" stop-color="#0d7ff2" stop-opacity="0"></stop>
                            </radialGradient>
                        </defs>
                        <circle cx="150" cy="150" fill="url(#glow)" r="150"></circle>
                        <path class="stroke-primary/20" d="M150 50 v 200 M50 150 h 200" stroke-width="1"></path>
                        <path class="animate-link-flow stroke-primary/50" d="M 50 150 C 100 100, 200 100, 250 150" stroke-width="2"></path>
                        <path class="animate-link-flow stroke-primary/50 [animation-delay:-1.5s]" d="M 150 50 C 200 100, 200 200, 150 250" stroke-width="2"></path>
                        <path class="animate-link-flow stroke-primary/50 [animation-delay:-0.5s]" d="M 250 150 C 200 200, 100 200, 50 150" stroke-width="2"></path>
                        <path class="animate-link-flow stroke-primary/50 [animation-delay:-2s]" d="M 150 250 C 100 200, 100 100, 150 50" stroke-width="2"></path>
                        <circle class="fill-primary/20" cx="50" cy="150" r="4"></circle>
                        <circle class="fill-primary/20" cx="250" cy="150" r="4"></circle>
                        <circle class="fill-primary/20" cx="150" cy="50" r="4"></circle>
                        <circle class="fill-primary/20" cx="150" cy="250" r="4"></circle>
                        <circle class="animate-data-pulse fill-primary" cx="150" cy="150" r="30"></circle>
                        <foreignObject height="60" width="60" x="120" y="120">
                            <div class="flex items-center justify-center h-full w-full text-white">
                                <span class="material-symbols-outlined text-4xl">link</span>
                            </div>
                        </foreignObject>
                    </svg>
                </div>
                <div class="flex flex-col gap-3 mt-6">
                    <h2 class="text-4xl font-bold text-white tracking-tight">Turn Clicks Into Cash.</h2>
                    <p class="text-slate-300 max-w-md text-lg">Transform every short link into recurring publisher revenue with live analytics and instant payouts.</p>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    const strength = { 0: 'w-0', 1: 'w-1/4', 2: 'w-2/4', 3: 'w-3/4', 4: 'w-full' };
    const colors = { 0: 'bg-slate-500', 1: 'bg-red-500', 2: 'bg-yellow-500', 3: 'bg-blue-500', 4: 'bg-green-500' };

    function checkPasswordStrength(event) {
        const password = event.target.value || '';
        const wrapper = document.getElementById('strength-bar-wrapper');
        const bar = document.getElementById('strength-bar');
        if (!wrapper || !bar) return;

        if (password.length === 0) {
            wrapper.classList.add('hidden');
            return;
        }
        wrapper.classList.remove('hidden');

        let score = 0;
        if (password.length >= 8) score++;
        if (/[a-z]/.test(password)) score++;
        if (/[A-Z]/.test(password)) score++;
        if (/[0-9]/.test(password)) score++;

        Array.from(bar.classList).forEach(cls => {
            if (cls.startsWith('w-') || cls.startsWith('bg-')) {
                bar.classList.remove(cls);
            }
        });
        bar.classList.add(strength[score], colors[score]);
    }

    function toggleRegisterPassword() {
        const pw = document.getElementById('register-password');
        const confirmPw = document.getElementById('register-password-confirm');
        const icon = document.getElementById('register-password-toggle');
        if (!pw || !icon) return;
        const nextType = pw.type === 'password' ? 'text' : 'password';
        pw.type = nextType;
        if (confirmPw) confirmPw.type = nextType;
        icon.textContent = nextType === 'text' ? 'visibility_off' : 'visibility';
    }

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
        const passwordInput = document.getElementById('register-password');
        if (passwordInput && passwordInput.value) {
            checkPasswordStrength({ target: passwordInput });
        }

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
