@php
    $siteName = setting('site_name') ?: (config('app.name') && config('app.name') !== 'Laravel' ? config('app.name') : 'MRShort');
    $supportEmail = setting('contact_email') ?: setting('support_email') ?: 'support@mrshort.io';
    $localeService = app(\App\Services\Seo\SeoLocaleService::class);
    $schemaBuilder = app(\App\Services\Seo\SeoSchemaBuilder::class);
    $currentLocale = $localeService->currentLocale();
    $isRtl = $localeService->isRtl($currentLocale);
    $canonicalUrl = $localeService->localizedUrl('contact');
    $contactSchemas = [
        [
            '@type' => 'ContactPage',
            'name' => __('pages.contact.meta_title', ['site' => $siteName]),
            'url' => $canonicalUrl,
            'description' => __('pages.contact.meta_desc', ['site' => $siteName]),
        ],
        $schemaBuilder->breadcrumb([
            ['name' => __('seo.nav.home'), 'url' => $localeService->localizedUrl('home')],
            ['name' => __('seo.footer.contact'), 'url' => $canonicalUrl],
        ]),
    ];
@endphp
<!DOCTYPE html>
<html class="dark" lang="{{ $currentLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <x-seo-head
        :title="__('pages.contact.meta_title', ['site' => $siteName])"
        :description="__('pages.contact.meta_desc', ['site' => $siteName])"
        :canonical="$canonicalUrl"
        :schemas="$contactSchemas"
    />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300..700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet"/>
    {!! setting('front_head_code', '') !!}
</head>
<body class="bg-[#050505] text-white font-display overflow-x-hidden">
    @include('partials.header')

    <main class="pt-32 pb-24 px-4 sm:px-8 relative">
        <div class="max-w-6xl mx-auto">
            <div class="mb-14">
                <span class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full text-xs font-mono tracking-widest uppercase bg-cyan-500/10 text-cyan-300 border border-cyan-500/30 mb-6">
                    {{ __('pages.contact.badge') }}
                </span>
                <h1 class="text-5xl md:text-7xl font-bold tracking-tighter text-white mb-6 leading-none">
                    {{ __('pages.contact.h1_1') }}<br/>
                    <span class="text-cyan-400">{{ __('pages.contact.h1_2') }}</span>
                </h1>
                <p class="text-gray-300 text-lg max-w-2xl">
                    {{ __('pages.contact.subtitle') }}
                </p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                {{-- Contact Form --}}
                <div class="lg:col-span-7 bg-white/[0.03] border border-white/10 rounded-3xl p-8 md:p-10">
                    @if(session('success'))
                        <div class="mb-6 p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-sm flex items-start gap-3">
                            <span class="material-symbols-outlined text-emerald-400">check_circle</span>
                            <span>{{ session('success') }}</span>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="mb-6 p-4 rounded-2xl bg-red-500/10 border border-red-500/30 text-red-300 text-sm flex items-start gap-3">
                            <span class="material-symbols-outlined text-red-400">error</span>
                            <span>{{ __('pages.contact.review_errors') }}</span>
                        </div>
                    @endif

                    <form method="POST" action="{{ $localeService->localizedUrl('contact') }}" class="space-y-5">
                        @csrf

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div>
                                <label for="name" class="block text-xs font-medium text-gray-400 uppercase tracking-widest mb-2">
                                    {{ __('pages.contact.label_name') }} <span class="text-red-500">*</span>
                                </label>
                                <input
                                    type="text"
                                    id="name"
                                    name="name"
                                    value="{{ old('name', auth()->user()?->name) }}"
                                    required
                                    maxlength="120"
                                    placeholder="Alex Morgan"
                                    class="w-full bg-black/40 border {{ $errors->has('name') ? 'border-red-500/60' : 'border-white/15' }} rounded-xl px-4 py-3.5 text-white placeholder-gray-500 focus:outline-none focus:border-cyan-400 transition-colors"
                                />
                                @error('name')
                                    <p class="mt-1.5 text-xs text-red-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="email" class="block text-xs font-medium text-gray-400 uppercase tracking-widest mb-2">
                                    {{ __('pages.contact.label_email') }} <span class="text-red-500">*</span>
                                </label>
                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    value="{{ old('email', auth()->user()?->email) }}"
                                    required
                                    maxlength="255"
                                    placeholder="you@example.com"
                                    class="w-full bg-black/40 border {{ $errors->has('email') ? 'border-red-500/60' : 'border-white/15' }} rounded-xl px-4 py-3.5 text-white placeholder-gray-500 focus:outline-none focus:border-cyan-400 transition-colors"
                                />
                                @error('email')
                                    <p class="mt-1.5 text-xs text-red-400">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div>
                            <label for="subject" class="block text-xs font-medium text-gray-400 uppercase tracking-widest mb-2">
                                {{ __('pages.contact.label_topic') }} <span class="text-red-500">*</span>
                            </label>
                            <select
                                id="subject"
                                name="subject"
                                required
                                class="w-full bg-gray-900 border {{ $errors->has('subject') ? 'border-red-500/60' : 'border-white/15' }} rounded-xl px-4 py-3.5 text-white focus:outline-none focus:border-cyan-400 transition-colors"
                            >
                                <option value="general" class="bg-gray-900 text-white" @selected(old('subject') === 'general')>{{ __('pages.contact.topic_general') }}</option>
                                <option value="payouts" class="bg-gray-900 text-white" @selected(old('subject') === 'payouts')>{{ __('pages.contact.topic_payouts') }}</option>
                                <option value="technical" class="bg-gray-900 text-white" @selected(old('subject') === 'technical')>{{ __('pages.contact.topic_technical') }}</option>
                                <option value="advertising" class="bg-gray-900 text-white" @selected(old('subject') === 'advertising')>{{ __('pages.contact.topic_advertising') }}</option>
                                <option value="abuse" class="bg-gray-900 text-white" @selected(old('subject') === 'abuse')>{{ __('pages.contact.topic_abuse') }}</option>
                            </select>
                            @error('subject')
                                <p class="mt-1.5 text-xs text-red-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="message" class="block text-xs font-medium text-gray-400 uppercase tracking-widest mb-2">
                                {{ __('pages.contact.label_message') }} <span class="text-red-500">*</span>
                            </label>
                            <textarea
                                id="message"
                                name="message"
                                rows="5"
                                required
                                minlength="15"
                                maxlength="4000"
                                placeholder="{{ __('pages.contact.placeholder_message') }}"
                                class="w-full bg-black/40 border {{ $errors->has('message') ? 'border-red-500/60' : 'border-white/15' }} rounded-xl px-4 py-3.5 text-white placeholder-gray-500 focus:outline-none focus:border-cyan-400 transition-colors resize-none"
                            >{{ old('message') }}</textarea>
                            @error('message')
                                <p class="mt-1.5 text-xs text-red-400">{{ $message }}</p>
                            @enderror
                        </div>

                        @if(app(\App\Services\CaptchaService::class)->shouldShow('contact'))
                            <div>
                                <x-captcha form="contact" />
                                @error('captcha')
                                    <p class="mt-1.5 text-xs text-red-400">{{ $message }}</p>
                                @enderror
                            </div>
                        @endif

                        <button
                            type="submit"
                            class="w-full bg-gradient-to-r from-[#00BFFF] to-[#FF00FF] text-white font-bold py-4 px-8 rounded-full hover:opacity-90 transition-opacity flex items-center justify-center gap-2 cursor-pointer"
                        >
                            <span class="material-symbols-outlined">send</span>
                            <span>{{ __('pages.contact.send_btn') }}</span>
                        </button>
                    </form>
                </div>

                {{-- Direct Channels Sidebar --}}
                <div class="lg:col-span-5 space-y-6">
                    <div class="bg-white/[0.03] border border-white/10 rounded-3xl p-8">
                        <span class="material-symbols-outlined text-4xl text-electric-blue mb-4">mail</span>
                        <h2 class="text-xl font-bold text-white mb-2">{{ __('pages.contact.email_title') }}</h2>
                        <p class="text-gray-400 text-sm leading-relaxed mb-4">
                            {{ __('pages.contact.email_desc') }}
                        </p>
                        <a href="mailto:{{ $supportEmail }}" class="text-cyan-400 hover:text-cyan-300 font-mono text-sm underline">
                            {{ $supportEmail }}
                        </a>
                    </div>

                    <div class="bg-white/[0.03] border border-white/10 rounded-3xl p-8">
                        <span class="material-symbols-outlined text-4xl text-red-400 mb-4">shield</span>
                        <h2 class="text-xl font-bold text-white mb-2">{{ __('pages.contact.dmca_title') }}</h2>
                        <p class="text-gray-400 text-sm leading-relaxed mb-4">
                            {{ __('pages.contact.dmca_desc') }}
                        </p>
                        <a href="{{ url('/dmca') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-red-300 hover:text-white transition-colors">
                            <span>{{ __('pages.contact.dmca_cta') }}</span>
                            <span class="material-symbols-outlined text-base">arrow_forward</span>
                        </a>
                    </div>

                    <div class="bg-white/[0.03] border border-white/10 rounded-3xl p-8">
                        <span class="material-symbols-outlined text-4xl text-bright-magenta mb-4">lightbulb</span>
                        <h2 class="text-xl font-bold text-white mb-2">{{ __('pages.contact.feedback_title') }}</h2>
                        <p class="text-gray-400 text-sm leading-relaxed mb-4">
                            {{ __('pages.contact.feedback_desc') }}
                        </p>
                        <a href="{{ $localeService->localizedPath('/feedback') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-fuchsia-300 hover:text-white transition-colors">
                            <span>{{ __('pages.contact.feedback_cta') }}</span>
                            <span class="material-symbols-outlined text-base">arrow_forward</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    @include('partials.footer')
    {!! setting('footer_code', '') !!}
</body>
</html>
