@php
    $slotSize = $size ?? '300x250';
    $variant = $variant ?? 'publisher';
    $brand = setting('site_name', config('app.name', 'MRShort'));
@endphp

@if($slotSize === '728x90')
    <a href="{{ url('/register') }}" target="_blank" rel="noopener noreferrer"
       style="display:flex;align-items:center;justify-content:space-between;gap:12px;width:100%;height:100%;padding:10px 18px;text-decoration:none;border-radius:8px;background:linear-gradient(135deg,#0f172a 0%,#1e1b4b 55%,#0e7490 100%);border:1px solid rgba(56,189,248,0.28);color:#f8fafc;box-sizing:border-box;">
        <div style="display:flex;align-items:center;gap:12px;min-width:0;">
            <div style="width:38px;height:38px;border-radius:10px;background:rgba(6,182,212,0.18);border:1px solid rgba(6,182,212,0.4);display:flex;align-items:center;justify-content:center;flex-shrink:0;color:#22d3ee;">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            </div>
            <div style="min-width:0;">
                <div style="font-size:13px;font-weight:700;letter-spacing:0.01em;color:#ffffff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Monetize Every Link with {{ $brand }} — Industry-Leading Global CPM</div>
                <div style="font-size:11px;color:#cbd5e1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Fast Crypto, PayPal &amp; Bank payouts • Real-time analytics • +20% Referral commission</div>
            </div>
        </div>
        <span style="padding:7px 14px;border-radius:8px;background:linear-gradient(90deg,#06b6d4,#3b82f6);color:#ffffff;font-size:12px;font-weight:700;white-space:nowrap;flex-shrink:0;">Start Earning →</span>
    </a>
@elseif($slotSize === '160x600')
    <a href="{{ $variant === 'advertiser' ? url('/register') : url('/payout-rates') }}" target="_blank" rel="noopener noreferrer"
       style="display:flex;flex-direction:column;justify-content:space-between;width:100%;height:100%;padding:18px 14px;text-decoration:none;border-radius:8px;background:linear-gradient(180deg,#0f172a 0%,#172554 55%,#083344 100%);border:1px solid rgba(56,189,248,0.25);color:#f8fafc;text-align:center;box-sizing:border-box;">
        <div>
            <span style="display:inline-block;padding:3px 8px;border-radius:999px;background:rgba(6,182,212,0.18);color:#67e8f9;font-size:10px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;">{{ $brand }} Network</span>
            <div style="width:46px;height:46px;margin:18px auto 12px;border-radius:12px;background:rgba(59,130,246,0.2);border:1px solid rgba(96,165,250,0.35);display:flex;align-items:center;justify-content:center;color:#38bdf8;">
                @if($variant === 'advertiser')
                    <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                @else
                    <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                @endif
            </div>
            <div style="font-size:15px;font-weight:800;line-height:1.35;color:#ffffff;margin-bottom:10px;">
                @if($variant === 'advertiser')
                    Reach Real Global Visitors
                @else
                    Turn Every Click Into Cash
                @endif
            </div>
            <div style="font-size:11.5px;line-height:1.55;color:#cbd5e1;">
                @if($variant === 'advertiser')
                    Launch geo-targeted Pop-Under &amp; Telegram ad campaigns in 60 seconds with anti-bot protection.
                @else
                    Shorten links via Dashboard, Telegram Bot API, or Full-Page Script and withdraw from ${{ number_format((float) setting('min_withdrawal_amount', 5), 2) }}.
                @endif
            </div>
        </div>
        <div style="display:flex;flex-direction:column;gap:8px;">
            <div style="padding:8px;border-radius:8px;background:rgba(15,23,42,0.55);border:1px solid rgba(148,163,184,0.18);font-size:11px;color:#93c5fd;">
                @if($variant === 'advertiser')
                    190+ Countries • Instant Setup
                @else
                    VIP &amp; Telegram +30% Bonus
                @endif
            </div>
            <span style="display:block;padding:9px 10px;border-radius:8px;background:linear-gradient(90deg,#06b6d4,#3b82f6);color:#ffffff;font-size:12px;font-weight:700;">
                {{ $variant === 'advertiser' ? 'Advertise Now →' : 'See Payout Rates →' }}
            </span>
        </div>
    </a>
@else
    <a href="{{ $variant === 'advertiser' ? url('/register') : url('/payout-rates') }}" target="_blank" rel="noopener noreferrer"
       style="display:flex;flex-direction:column;justify-content:space-between;width:100%;height:100%;padding:18px;text-decoration:none;border-radius:10px;background:linear-gradient(145deg,#0f172a 0%,#1e1b4b 55%,#083344 100%);border:1px solid rgba(56,189,248,0.28);color:#f8fafc;box-sizing:border-box;">
        <div>
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
                <span style="padding:3px 9px;border-radius:999px;background:rgba(6,182,212,0.18);color:#67e8f9;font-size:10px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;">{{ $variant === 'advertiser' ? 'Self-Serve Ads' : 'Publisher Program' }}</span>
                <span style="font-size:11px;font-weight:600;color:#94a3b8;">{{ $brand }}</span>
            </div>
            <div style="font-size:16px;font-weight:800;line-height:1.3;color:#ffffff;margin-bottom:8px;">
                @if($variant === 'advertiser')
                    Promote Your Website or Telegram Channel
                @else
                    Shorten Links &amp; Get Paid Daily
                @endif
            </div>
            <div style="font-size:12px;line-height:1.55;color:#cbd5e1;">
                @if($variant === 'advertiser')
                    Target by country, device &amp; OS. Verified human traffic with real-time impression &amp; click tracking.
                @else
                    High global CPM rates, instant USDT/Crypto &amp; PayPal withdrawals, and VIP rewards.
                @endif
            </div>
        </div>
        <div style="display:flex;align-items:center;justify-content:space-between;padding-top:10px;border-top:1px solid rgba(148,163,184,0.18);">
            <span style="font-size:11px;color:#7dd3fc;font-weight:600;">{{ $variant === 'advertiser' ? 'Crypto & Card Accepted' : '100% Free Forever' }}</span>
            <span style="padding:6px 12px;border-radius:7px;background:linear-gradient(90deg,#06b6d4,#3b82f6);color:#ffffff;font-size:12px;font-weight:700;">{{ $variant === 'advertiser' ? 'Launch Ad →' : 'View Rates →' }}</span>
        </div>
    </a>
@endif
