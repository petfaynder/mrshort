@php
    $customLogoUrl = trim((string) setting('logo_url', ''));
    if ($customLogoUrl !== '' && !str_starts_with($customLogoUrl, 'http://') && !str_starts_with($customLogoUrl, 'https://')) {
        $customLogoUrl = asset(ltrim($customLogoUrl, '/'));
    }
@endphp
@if($customLogoUrl !== '')
<img src="{{ $customLogoUrl }}" alt="{{ setting('site_name', config('app.name', 'MRShort')) }}" {{ $attributes->merge(['class' => 'object-contain']) }} />
@else
<svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg" {{ $attributes }}>
    <defs>
        <linearGradient id="mrshort-logo-grad" x1="6" y1="42" x2="42" y2="6" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#00BFFF"/>
            <stop offset="100%" stop-color="#FF00FF"/>
        </linearGradient>
    </defs>
    <path d="M20.5 27.5L27.5 20.5" stroke="url(#mrshort-logo-grad)" stroke-width="4" stroke-linecap="round"/>
    <path d="M17.2 21.8L13.4 25.6C10.3 28.7 10.3 33.7 13.4 36.8C16.5 39.9 21.5 39.9 24.6 36.8L28.4 33" stroke="url(#mrshort-logo-grad)" stroke-width="4" stroke-linecap="round"/>
    <path d="M30.8 26.2L34.6 22.4C37.7 19.3 37.7 14.3 34.6 11.2C31.5 8.1 26.5 8.1 23.4 11.2L19.6 15" stroke="url(#mrshort-logo-grad)" stroke-width="4" stroke-linecap="round"/>
</svg>
@endif
