<x-guest-layout>
    <div class="mb-5">
        <div class="w-12 h-12 rounded-xl bg-cyan-500/15 border border-cyan-500/30 flex items-center justify-center mb-4">
            <span class="material-symbols-outlined text-cyan-400 text-2xl">mark_email_unread</span>
        </div>
        <h1 class="text-2xl font-bold text-white tracking-tight" style="font-family: 'Space Grotesk', sans-serif;">Verify Your Email</h1>
        <p class="mt-2 text-sm text-slate-300 leading-relaxed">
            {{ __('Thanks for signing up! Before getting started, please verify your email address by clicking the link we just emailed to you. Didn\'t receive it? We\'ll gladly send another.') }}
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 p-3.5 text-sm text-emerald-300 flex items-start gap-2.5">
            <span class="material-symbols-outlined text-emerald-400 text-lg shrink-0">check_circle</span>
            <span>{{ __('A new verification link has been sent to the email address you provided during registration.') }}</span>
        </div>
    @endif

    <div class="mt-6 flex flex-col sm:flex-row items-center justify-between gap-3">
        <form method="POST" action="{{ route('verification.send') }}" class="w-full sm:w-auto">
            @csrf
            <button type="submit" class="w-full sm:w-auto py-2.5 px-5 rounded-xl bg-gradient-to-r from-[#00BFFF] to-[#FF00FF] text-white font-bold text-sm hover:opacity-90 transition-opacity cursor-pointer">
                {{ __('Resend Verification Email') }}
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-sm text-slate-400 hover:text-white underline transition-colors cursor-pointer">
                {{ __('Log Out') }}
            </button>
        </form>
    </div>
</x-guest-layout>
