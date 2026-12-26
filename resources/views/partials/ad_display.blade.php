@php
    $declaredSize = $ad->ad_data['size'] ?? '300x250';
    $rawAdUrl = $ad->ad_data['url'] ?? null;
    $resolvedAdUrl = $rawAdUrl
        ? (str_starts_with($rawAdUrl, '/') ? url($rawAdUrl) : $rawAdUrl)
        : '#';
@endphp
@if ($ad->ad_type === \App\Enums\AdType::Banner)
    @if (!empty($ad->ad_data['custom_js']))
        <div class="banner-js-content w-full h-full overflow-hidden relative" style="max-width: 100%; max-height: 100%;">
            {!! $ad->ad_data['custom_js'] !!}
        </div>
    @elseif (!empty($ad->ad_data['image']))
        @php
            $sizeParts = explode('x', $declaredSize);
            $width = $sizeParts[0] ?? 'auto';
            $height = $sizeParts[1] ?? 'auto';
            $style = ($width !== 'auto' && $height !== 'auto') ? "width: {$width}px; height: {$height}px; max-width: 100%; object-fit: cover;" : 'max-width: 100%; height: auto;';
        @endphp
        <a href="{{ $resolvedAdUrl }}" target="_blank" rel="noopener noreferrer" style="display:flex;align-items:center;justify-content:center;width:100%;height:100%;">
            <img src="{{ asset('storage/' . $ad->ad_data['image']) }}" alt="Sponsored Banner" style="{{ $style }}" onerror="this.style.display='none';">
        </a>
    @elseif (!empty($rawAdUrl))
        <a href="{{ $resolvedAdUrl }}" target="_blank" rel="noopener noreferrer"
           style="display:flex;align-items:center;justify-content:center;gap:8px;width:100%;height:100%;padding:12px 16px;text-decoration:none;border-radius:8px;background:linear-gradient(135deg,#4f46e5 0%,#7c3aed 55%,#0891b2 100%);color:#ffffff;font-weight:700;font-size:14px;box-sizing:border-box;">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" style="flex-shrink:0;">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
            </svg>
            <span>Visit Sponsor</span>
        </a>
    @else
        @include('partials.house_ad_fallback', ['size' => $declaredSize])
    @endif
@elseif ($ad->ad_type === \App\Enums\AdType::Html && !empty($ad->ad_data['content']))
    <div class="html-content w-full h-full flex items-center justify-center overflow-hidden">
        {!! $ad->ad_data['content'] !!}
    </div>
@elseif ($ad->ad_type === \App\Enums\AdType::ThirdParty && !empty($ad->ad_data['code']))
    <div class="third-party-content w-full h-full flex items-center justify-center overflow-hidden">
        {!! $ad->ad_data['code'] !!}
    </div>
@else
    @include('partials.house_ad_fallback', ['size' => $declaredSize])
@endif
