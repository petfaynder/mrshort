@php
    $localeService = app(\App\Services\Seo\SeoLocaleService::class);
    $currentLocale = $localeService->currentLocale();
    $isRtl = $localeService->isRtl($currentLocale);
@endphp
<!DOCTYPE html>
<html class="dark" lang="{{ $currentLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <x-seo-head
        :title="__('seo.payment_proof.title') . ' - ' . $siteName"
        :description="__('seo.payment_proof.subtitle')"
        :canonical="$canonicalUrl"
        :schemas="$schemas"
    />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet"/>
    {!! setting('front_head_code', '') !!}
</head>
<body class="bg-[#050505] text-white font-display overflow-x-hidden">
    @include('partials.header')

    <main class="pt-32 pb-24 px-4 sm:px-8 relative">
        <div class="max-w-6xl mx-auto">
            <nav class="mb-6" aria-label="Breadcrumb">
                <ol class="flex items-center gap-2 text-sm text-gray-400">
                    <li><a href="{{ $localeService->localizedUrl('home') }}" class="hover:text-electric-blue transition-colors">{{ __('seo.nav.home') }}</a></li>
                    <li><span class="text-gray-600">/</span></li>
                    <li class="text-white">{{ __('seo.nav.payment_proof') }}</li>
                </ol>
            </nav>

            <div class="mb-14">
                <span class="inline-flex items-center px-4 py-1.5 rounded-full text-xs font-mono tracking-widest uppercase bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 mb-6">
                    {{ __('seo.payment_proof.badge') }}
                </span>
                <h1 class="text-4xl sm:text-6xl font-bold tracking-tight text-white mb-5 leading-tight">
                    {{ __('seo.payment_proof.title') }}
                </h1>
                <p class="text-gray-300 text-lg max-w-3xl">
                    {{ __('seo.payment_proof.subtitle') }}
                </p>
            </div>

            {{-- Payout Rail Transparency Cards --}}
            <div class="mb-16">
                <h2 class="text-2xl font-bold text-white mb-6">{{ __('seo.payment_proof.rail_heading') }}</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
                    @foreach($payoutRails as $rail)
                    <div class="p-6 rounded-3xl bg-white/[0.03] border border-white/10 hover:border-emerald-500/30 transition">
                        <span class="material-symbols-outlined text-4xl text-electric-blue mb-4">{{ $rail['icon'] }}</span>
                        <h3 class="text-lg font-bold text-white mb-3">{{ $rail['name'] }}</h3>
                        <div class="space-y-1.5 text-xs font-mono text-gray-300 mb-3">
                            <p>{{ __('pages.payment_proof_ui.min_label') }}: <span class="text-emerald-400 font-semibold">{{ $rail['min'] }}</span></p>
                            <p>{{ __('pages.payment_proof_ui.fee_label') }}: <span class="text-white">{{ $rail['fee'] }}</span></p>
                            <p>{{ __('pages.payment_proof_ui.sla_label') }}: <span class="text-cyan-300">{{ $rail['sla'] }}</span></p>
                        </div>
                        <p class="text-xs text-gray-400 leading-relaxed">{{ $rail['note'] }}</p>
                    </div>
                    @endforeach
                </div>
            </div>

            {{-- Real-Time Verified Ledger --}}
            <div class="mb-16">
                <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
                    <div>
                        <h2 class="text-2xl font-bold text-white">{{ __('seo.payment_proof.ledger_heading') }}</h2>
                        <p class="text-sm text-gray-400 mt-1">{{ __('pages.payment_proof_ui.ledger_sub') }}</p>
                    </div>
                    @if($totalPaidCount > 0)
                    <span class="px-4 py-1.5 rounded-full text-xs font-mono bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">
                        {{ __('pages.payment_proof_ui.verified_count', ['count' => number_format($totalPaidCount)]) }}
                    </span>
                    @endif
                </div>

                @if($withdrawals->isNotEmpty())
                <div class="overflow-x-auto rounded-3xl border border-white/10 bg-white/[0.02]">
                    <table class="w-full text-start border-collapse">
                        <thead>
                            <tr class="border-b border-white/10 bg-white/[0.04] text-xs font-mono uppercase tracking-wider text-gray-400">
                                <th class="py-4 px-6">{{ __('seo.payment_proof.col_user') }}</th>
                                <th class="py-4 px-6">{{ __('seo.payment_proof.col_method') }}</th>
                                <th class="py-4 px-6">{{ __('seo.payment_proof.col_amount') }}</th>
                                <th class="py-4 px-6">{{ __('seo.payment_proof.col_date') }}</th>
                                <th class="py-4 px-6">{{ __('seo.payment_proof.col_status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/5 text-sm">
                            @foreach($withdrawals as $row)
                            <tr class="hover:bg-white/[0.03] transition-colors">
                                <td class="py-4 px-6 font-mono text-white">{{ $row['masked_user'] }}</td>
                                <td class="py-4 px-6 text-gray-300">{{ $row['method'] }}</td>
                                <td class="py-4 px-6 font-mono font-bold text-emerald-400 tabular-nums">${{ number_format($row['amount'], 2) }}</td>
                                <td class="py-4 px-6 text-gray-400">{{ $row['date'] }}</td>
                                <td class="py-4 px-6">
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                        {{ __('seo.payment_proof.status_paid') }}
                                    </span>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="p-8 sm:p-10 rounded-3xl bg-white/[0.03] border border-white/10 text-center">
                    <span class="material-symbols-outlined text-5xl text-emerald-400 mb-4">verified_user</span>
                    <p class="text-gray-200 max-w-2xl mx-auto leading-relaxed">
                        {{ __('seo.payment_proof.empty_ledger') }}
                    </p>
                </div>
                @endif
            </div>

            {{-- Cross Links & CTA --}}
            <div class="p-8 sm:p-10 rounded-3xl bg-gradient-to-r from-emerald-600/15 via-cyan-600/15 to-indigo-600/15 border border-white/15 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-6">
                <div>
                    <h2 class="text-2xl font-bold text-white mb-2">{{ __('pages.payment_proof_ui.cta_title', ['amount' => number_format($minWithdraw, 2)]) }}</h2>
                    <p class="text-gray-300 text-sm sm:text-base">{{ __('pages.payment_proof_ui.cta_sub') }}</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ $localeService->localizedUrl('payout.rates') }}" class="px-6 py-3.5 rounded-xl bg-white/10 hover:bg-white/15 border border-white/20 text-white font-semibold transition">
                        {{ __('seo.nav.payout_rates') }}
                    </a>
                    <a href="{{ route('register') }}" class="px-6 py-3.5 rounded-xl bg-white text-black font-bold hover:bg-gray-200 transition">
                        {{ __('seo.nav.sign_up_free') }} →
                    </a>
                </div>
            </div>
        </div>
    </main>

    @include('partials.footer')
    {!! setting('footer_code', '') !!}
</body>
</html>
