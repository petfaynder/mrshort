<?php

use App\Http\Controllers\Admin\ImpersonationController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\LinkController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SeoLandingController;
use App\Http\Controllers\TutorialController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\UpdateLastLogin;
use App\Http\Middleware\VerifyEmailIfEnabled;
use Illuminate\Support\Facades\Route;

// Technical SEO & GEO Endpoints
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/sitemaps/{segment}.xml', [SeoController::class, 'sitemapSegment'])
    ->whereIn('segment', ['static', 'alternatives', 'monetize', 'blogs'])
    ->name('seo.sitemap.segment');
Route::get('/image-sitemap.xml', [SeoController::class, 'imageSitemap'])->name('seo.image-sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');
Route::get('/llms.txt', [SeoController::class, 'llms'])->name('seo.llms');
Route::get('/llms-full.txt', [SeoController::class, 'llmsFull'])->name('seo.llms-full');
Route::get('/indexnow-key.txt', [SeoController::class, 'indexNowKey'])->name('seo.indexnow');
Route::get('/{indexnowKey}.txt', [SeoController::class, 'indexNowRootKey'])
    ->where('indexnowKey', '[A-Za-z0-9-]{16,128}')
    ->name('seo.indexnow.root');

// Canonical 301 Redirects for explicit /en prefix (English is default at root /)
Route::get('/en', [SeoLandingController::class, 'redirectDefaultLocale'])->name('seo.en-root-redirect');
Route::get('/en/{any}', [SeoLandingController::class, 'redirectDefaultLocale'])
    ->where('any', '.*')
    ->name('seo.en-any-redirect');

// High-Intent SEO Landing Pages & Hubs (English Default)
Route::get('/cpm-calculator', [SeoLandingController::class, 'cpmCalculator'])->name('seo.cpm-calculator');
Route::get('/faq', [SeoLandingController::class, 'faq'])->name('seo.faq');
Route::get('/payment-proof', [SeoLandingController::class, 'paymentProof'])->name('seo.payment-proof');
Route::get('/advertising-rates', [SeoLandingController::class, 'advertisingRates'])->name('seo.advertising-rates');
Route::get('/alternatives', [SeoLandingController::class, 'alternativesIndex'])->name('seo.alternatives.index');
Route::get('/alternatives/{competitor}', [SeoLandingController::class, 'comparison'])->name('seo.comparison');
Route::get('/monetize', [SeoLandingController::class, 'monetizeIndex'])->name('seo.monetize.index');
Route::get('/monetize/{channel}', [SeoLandingController::class, 'monetize'])->name('seo.monetize');

// Legacy AdLinkFly Auth 301 Redirects (SEO & Publisher Migration Compatibility)
Route::permanentRedirect('/auth/signin', '/login');
Route::permanentRedirect('/auth/signup', '/register');
Route::permanentRedirect('/auth/forgot-password', '/forgot-password');

// Google OAuth Routes
Route::get('/auth/google', [GoogleController::class, 'redirectToGoogle'])->name('auth.google');
Route::get('/auth/google/callback', [GoogleController::class, 'handleGoogleCallback'])->name('auth.google.callback');

// Public Marketing, Rates, Docs, Contact & Legal Pages (closure-free for route:cache)
Route::view('/', 'welcome')->name('home');
Route::view('/payout-rates', 'payout-rates')->name('payout.rates');
Route::view('/privacy-policy', 'pages.privacy-policy')->name('privacy.policy');
Route::view('/terms-of-service', 'pages.terms-of-service')->name('terms.of.service');
Route::view('/cookie-policy', 'pages.cookie-policy')->name('cookie.policy');
Route::view('/api-documentation', 'pages.api-documentation')->name('api.documentation');

// Public Contact Page
Route::get('/contact', [ContactController::class, 'show'])->name('contact');
Route::post('/contact', [ContactController::class, 'submit'])->middleware('throttle:15,1')->name('contact.submit');

// DMCA Complaint Route (supports direct /dmca/{linkCode} and general /dmca lookup)
Route::get('/dmca/{linkCode?}', \App\Livewire\DmcaComplaintForm::class)
    ->middleware('throttle:20,1')
    ->name('dmca.complaint');

// Blog Routes
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/category/{slug}', [BlogController::class, 'category'])->name('blog.category');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');

// Feedback System Routes (Publicly Accessible)
Route::get('/feedback', \App\Livewire\Feedback\FeedbackBoard::class)->name('feedback.index');
Route::get('/feedback/roadmap', \App\Livewire\Feedback\Roadmap::class)->name('feedback.roadmap');
Route::get('/feedback/{slug}', \App\Livewire\Feedback\FeedbackDetail::class)->name('feedback.show');

// Localized Public & SEO Routes (Stateless URL-prefix multilingual architecture)
Route::prefix('{locale}')
    ->whereIn('locale', ['tr', 'es', 'pt', 'de', 'fr', 'ar', 'hi'])
    ->middleware('set.public.locale')
    ->name('localized.')
    ->group(function () {
        Route::view('/', 'welcome')->name('home');
        Route::view('/payout-rates', 'payout-rates')->name('payout.rates');
        Route::get('/cpm-calculator', [SeoLandingController::class, 'cpmCalculator'])->name('seo.cpm-calculator');
        Route::get('/faq', [SeoLandingController::class, 'faq'])->name('seo.faq');
        Route::get('/payment-proof', [SeoLandingController::class, 'paymentProof'])->name('seo.payment-proof');
        Route::get('/advertising-rates', [SeoLandingController::class, 'advertisingRates'])->name('seo.advertising-rates');
        Route::get('/alternatives', [SeoLandingController::class, 'alternativesIndex'])->name('seo.alternatives.index');
        Route::get('/alternatives/{competitor}', [SeoLandingController::class, 'comparison'])->name('seo.comparison');
        Route::get('/monetize', [SeoLandingController::class, 'monetizeIndex'])->name('seo.monetize.index');
        Route::get('/monetize/{channel}', [SeoLandingController::class, 'monetize'])->name('seo.monetize');

        Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
        Route::get('/blog/category/{slug}', [BlogController::class, 'category'])->name('blog.category');
        Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');

        Route::view('/api-documentation', 'pages.api-documentation')->name('api.documentation');
        Route::get('/contact', [ContactController::class, 'show'])->name('contact');
        Route::post('/contact', [ContactController::class, 'submit'])->middleware('throttle:15,1')->name('contact.submit');
        Route::view('/privacy-policy', 'pages.privacy-policy')->name('privacy.policy');
        Route::view('/terms-of-service', 'pages.terms-of-service')->name('terms.of.service');
        Route::view('/cookie-policy', 'pages.cookie-policy')->name('cookie.policy');
        Route::get('/page/{slug}', [PageController::class, 'show'])->name('page.show');

        Route::get('/feedback', \App\Livewire\Feedback\FeedbackBoard::class)->name('feedback.index');
        Route::get('/feedback/roadmap', \App\Livewire\Feedback\Roadmap::class)->name('feedback.roadmap');
        Route::get('/feedback/{slug}', \App\Livewire\Feedback\FeedbackDetail::class)->name('feedback.show');
    });

// Tutorial completion route
Route::post('/tutorial/complete', [TutorialController::class, 'complete'])
    ->middleware(['auth'])
    ->name('tutorial.complete');

// Authenticated Publisher & Advertiser Dashboard Routes
Route::middleware(['auth', VerifyEmailIfEnabled::class, UpdateLastLogin::class])->group(function () {
    Route::view('/dashboard', 'user.dashboard.index')->name('dashboard');

    // Profile routes
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Core Publisher Management Routes
    Route::view('/user/links', 'user.links.index')->name('user.links.index');
    Route::view('/user/hidden-links', 'user.hidden-links.index')->name('user.hidden-links.index');
    Route::get('/user/withdrawals', \App\Livewire\User\Withdrawals::class)->name('user.withdrawals');
    Route::view('/user/tools', 'user.tools.index')->name('user.tools');
    Route::get('/user/tools/full-page-script', [UserController::class, 'fullPageScript'])->name('user.tools.full-page-script');
    Route::get('/user/tools/bookmarklet-script', [UserController::class, 'bookmarkletScript'])->name('user.tools.bookmarklet-script');
    Route::view('/user/referrals', 'user.referrals.index')->name('user.referrals');
    Route::get('/user/contact', \App\Livewire\User\TicketManager::class)->name('user.contact');
    Route::view('/user/reports', 'user.reports.index')->name('user.reports');
    Route::get('/user/settings', \App\Livewire\User\Settings::class)->name('user.settings');

    // Gamification & Engagement Routes
    Route::get('/user/achievements', \App\Livewire\User\Achievements::class)->name('user.achievements');
    Route::get('/user/inventory', \App\Livewire\User\Inventory::class)->name('user.inventory');
    Route::get('/user/leaderboard', \App\Livewire\User\Leaderboard::class)->name('user.leaderboard');
    Route::get('/user/daily-spin', \App\Livewire\User\DailySpin::class)->name('user.daily-spin');
    Route::get('/user/mystery-boxes', \App\Livewire\User\MysteryBoxes::class)->name('user.mystery-boxes');
    Route::get('/user/competition', \App\Livewire\User\WeeklyCompetition::class)->name('user.competition');
    Route::get('/user/battle-pass', \App\Livewire\User\BattlePass::class)->name('user.battle-pass');
    Route::get('/user/teams', \App\Livewire\User\TeamManager::class)->name('user.teams');
    Route::get('/user/vip', \App\Livewire\User\VipProgress::class)->name('user.vip');

    // Self-Serve Advertiser Campaign Routes
    Route::get('/user/ads', \App\Livewire\User\AdCampaigns::class)->name('user.ads.index');
    Route::get('/user/ads/create', \App\Livewire\User\CreateAdCampaign::class)->name('user.ads.create');
    Route::get('/user/ads/{adCampaign}/edit', \App\Livewire\User\EditAdCampaign::class)->name('user.ads.edit');
});

// Payment Gateway Webhooks
Route::post('/payment/cryptomus/callback', [PaymentController::class, 'cryptomusCallback'])->name('payment.cryptomus.callback');
Route::post('/payment/gumroad/callback', [PaymentController::class, 'gumroadCallback'])->name('payment.gumroad.callback');

require __DIR__.'/auth.php';

// Shortlink Creation Endpoints
Route::post('/links', [LinkController::class, 'store'])
    ->middleware('throttle:30,1')
    ->name('links.store');

Route::post('/guest/shorten', [LinkController::class, 'apiStore'])
    ->middleware('throttle:20,1')
    ->name('guest.shorten');

// Shortlink Password Unlock & Captcha Verification
Route::post('/link/{code}/unlock', [LinkController::class, 'unlockPassword'])
    ->middleware('throttle:20,1')
    ->name('link.unlock');

Route::post('/go/{code}/captcha', [LinkController::class, 'verifyCaptcha'])
    ->middleware('throttle:30,1')
    ->name('shortlink.captcha.verify');

// Ad Step Transition & Completion Routes (MUST precede /{code} catch-all)
Route::get('/link/{link:code}/step/{stepNumber}', [LinkController::class, 'showAdStep'])
    ->name('link.ad_step')
    ->whereNumber('stepNumber');

Route::get('/link/{link:code}/complete', [LinkController::class, 'recordClickAndRedirect'])
    ->name('link.complete');

// Ad Click Tracking Endpoint
Route::post('/ads/track-click/{adType}/{adId}', [LinkController::class, 'trackAdClick'])
    ->middleware('throttle:60,1')
    ->name('ads.track-click');

// Managed CMS Pages, Link Stats & Quick-Link Redirect
Route::get('/page/{slug}', [PageController::class, 'show'])->name('page.show');
Route::get('/stats/{code}', [LinkController::class, 'showStats'])->name('stats');
Route::get('/quick', [UserController::class, 'quickRedirect'])
    ->middleware('throttle:60,1')
    ->name('quick.redirect');

// Admin Impersonation (POST-only with CSRF & audit logging)
Route::middleware(['auth'])->group(function () {
    Route::post('/admin/users/{user}/login-as', [ImpersonationController::class, 'loginAs'])->name('admin.users.login-as');
    Route::post('/admin/stop-impersonation', [ImpersonationController::class, 'stop'])->name('admin.stop-impersonation');
});

// Shortlink Redirect (single-segment exact-reserved-word & locale guard — MUST be LAST)
Route::get('/{code}', [LinkController::class, 'redirect'])
    ->name('shortlink.redirect')
    ->where('code', '^(?!(?:admin|api|auth|livewire|storage|sanctum|filament|user|dashboard|profile|page|blog|feedback|contact|login|register|logout|forgot-password|reset-password|verify-email|confirm-password|password|email|link|links|go|guest|dmca|payment|tutorial|stats|quick|ads|alternatives|monetize|cpm-calculator|payout-rates|faq|payment-proof|advertising-rates|sitemaps|image-sitemap\.xml|llms-full\.txt|sitemap\.xml|robots\.txt|llms\.txt|indexnow-key\.txt|privacy-policy|terms-of-service|cookie-policy|api-documentation|up|en|tr|es|pt|de|fr|ar|hi)$)[A-Za-z0-9_-]{2,32}$');
