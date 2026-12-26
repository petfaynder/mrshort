<x-guest-layout>
    <div class="mb-5">
        <h1 class="text-2xl font-bold text-white tracking-tight" style="font-family: 'Space Grotesk', sans-serif;">Confirm Password</h1>
        <p class="mt-1.5 text-sm text-slate-300 leading-relaxed">
            {{ __('This is a secure area of the application. Please confirm your password before continuing.') }}
        </p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf

        <!-- Password -->
        <div>
            <label for="password" class="block text-sm font-medium text-slate-200 mb-1.5">{{ __('Password') }}</label>
            <input id="password"
                   type="password"
                   name="password"
                   required
                   autocomplete="current-password"
                   class="w-full rounded-xl bg-slate-950/80 border border-slate-700 text-white placeholder-slate-500 px-4 py-2.5 text-sm focus:outline-none focus:border-cyan-400 focus:ring-1 focus:ring-cyan-400" />
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <div class="flex justify-end pt-2">
            <button type="submit" class="w-full py-3 px-5 rounded-xl bg-gradient-to-r from-[#00BFFF] to-[#FF00FF] text-white font-bold text-sm hover:opacity-90 transition-opacity cursor-pointer">
                {{ __('Confirm') }}
            </button>
        </div>
    </form>
</x-guest-layout>
