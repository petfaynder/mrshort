<style>
    .info-section {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
        gap: 20px;
        width: 100%;
        max-width: 1000px;
        margin-top: 28px;
    }
    .info-card {
        background: var(--card-bg, rgba(255, 255, 255, 0.92));
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border: 1px solid var(--border-color, rgba(229, 231, 235, 0.8));
        border-radius: 16px;
        padding: 24px;
        box-shadow: 0 4px 24px rgba(0, 0, 0, 0.06);
    }
    .dark .info-card {
        background: var(--card-bg, rgba(31, 41, 55, 0.92));
        border-color: var(--border-color, rgba(55, 65, 81, 0.9));
    }
    .info-card .icon {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 16px;
    }
    .info-card .icon.red { background-color: rgba(239, 68, 68, 0.12); color: #EF4444; }
    .info-card .icon.blue { background-color: rgba(59, 130, 246, 0.12); color: #3B82F6; }
    .info-card .icon.green { background-color: rgba(34, 197, 94, 0.12); color: #22C55E; }
    .info-card h3 {
        font-size: 17px;
        font-weight: 600;
        margin: 0 0 8px 0;
    }
    .info-card p {
        font-size: 14px;
        color: var(--subtle-text, #6B7280);
        line-height: 1.6;
        margin: 0;
    }
    .dark .info-card p {
        color: var(--subtle-text, #9CA3AF);
    }
    .cta-section {
        background: var(--card-bg, rgba(255, 255, 255, 0.95));
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border: 1px solid var(--border-color, rgba(229, 231, 235, 0.8));
        border-radius: 16px;
        padding: 32px;
        box-shadow: 0 4px 24px rgba(0, 0, 0, 0.06);
        display: flex;
        flex-wrap: wrap;
        gap: 16px;
        justify-content: space-between;
        align-items: center;
        width: 100%;
        max-width: 1000px;
        margin-top: 24px;
    }
    .dark .cta-section {
        background: var(--card-bg, rgba(31, 41, 55, 0.95));
        border-color: var(--border-color, rgba(55, 65, 81, 0.9));
    }
    .cta-section h2 {
        font-size: 22px;
        font-weight: 700;
        margin: 0;
    }
    .cta-section p {
        font-size: 15px;
        color: var(--subtle-text, #6B7280);
        margin: 4px 0 0 0;
    }
    .dark .cta-section p {
        color: var(--subtle-text, #9CA3AF);
    }
    .cta-section .cta-button {
        background-color: var(--primary-color, #4F46E5);
        color: #fff;
        text-decoration: none;
        padding: 12px 24px;
        border-radius: 12px;
        font-weight: 600;
        transition: all 0.25s ease;
        display: inline-block;
    }
    .cta-section .cta-button:hover {
        background-color: var(--primary-hover, #4338CA);
        transform: translateY(-2px);
    }
</style>

<div class="info-section">
    <div class="info-card">
        <div class="icon red">
            <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg>
        </div>
        <h3>Create an account</h3>
        <p>Creating an account takes less than 2 minutes — just enter your name, email address, and password.</p>
    </div>
    <div class="info-card">
        <div class="icon blue">
            <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"/></svg>
        </div>
        <h3>Shorten and share links</h3>
        <p>Use our quick shortener, mass shrinker, or REST API to monetize links across any social channel.</p>
    </div>
    <div class="info-card">
        <div class="icon green">
            <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>
        </div>
        <h3>Earn money</h3>
        <p>Get paid for every verified visit based on our industry-leading global CPM payout rates.</p>
    </div>
</div>

<div class="cta-section">
    <div>
        <h2>Ready to start earning with {{ setting('site_name', config('app.name', 'MrShort')) }}?</h2>
        <p>Register your free publisher account today and monetize every click.</p>
    </div>
    <a href="{{ route('register') }}" class="cta-button">Sign Up Free</a>
</div>
