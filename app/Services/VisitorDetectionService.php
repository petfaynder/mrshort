<?php

namespace App\Services;

use Illuminate\Http\Request;
use App\Models\Country;
use Jenssegers\Agent\Agent;

class VisitorDetectionService
{
    /**
     * Ziyaretçi bilgilerini tespit et
     */
    public static function detect(Request $request): array
    {
        $agent = new Agent();
        $agent->setUserAgent($request->userAgent());
        
        return [
            'country' => self::detectCountry($request),
            'device' => self::detectDevice($agent),
            'os' => self::detectOS($agent),
            'browser' => self::detectBrowser($agent),
            'ip' => $request->ip(),
        ];
    }
    
    /**
     * Ülke tespiti - LinkClick kayıtlarından veya IP'den
     */
    protected static function detectCountry(Request $request): ?string
    {
        // Önce session'dan kontrol et
        if (session()->has('visitor_country')) {
            return session('visitor_country');
        }
        
        // IP tabanlı ülke tespiti için geoip veya 3rd party API kullanılabilir
        // Şimdilik basit bir header kontrolü yapalım
        $countryCode = null;
        
        // CloudFlare CF-IPCountry header'ı (güvenilir edge header)
        if ($request->header('CF-IPCountry')) {
            $countryCode = strtoupper($request->header('CF-IPCountry'));
        }
        // Not: X-Country gibi istemci tarafından sahtelenebilen header'lara güvenilmez.
        
        // Ülke kodunu doğrula
        if ($countryCode && $countryCode !== 'XX') {
            $country = Country::where('iso_code', $countryCode)->first();
            if ($country) {
                session(['visitor_country' => $countryCode]);
                return $countryCode;
            }
        }

        // Fallback to GeoIPService when CF-IPCountry header is absent
        try {
            $ip = $request->ip();
            if ($ip && !in_array($ip, ['127.0.0.1', '::1'], true)) {
                $geo = app(\App\Services\GeoIPService::class)->getCountryInfo($ip);
                if (!empty($geo['iso_code'])) {
                    $iso = strtoupper($geo['iso_code']);
                    session(['visitor_country' => $iso]);
                    return $iso;
                }
            }
        } catch (\Throwable $e) {
            // Ignore GeoIP fallback failure
        }
        
        return null; // Tespit edilemedi
    }
    
    /**
     * Cihaz türü tespiti
     */
    protected static function detectDevice(Agent $agent): string
    {
        if ($agent->isTablet()) {
            return 'Tablet';
        }
        
        if ($agent->isMobile()) {
            return 'Mobile';
        }
        
        return 'Desktop';
    }
    
    /**
     * İşletim sistemi tespiti
     */
    protected static function detectOS(Agent $agent): string
    {
        $platform = $agent->platform();
        
        // Normalize OS names to match admin panel values
        $osMap = [
            'Windows' => 'Windows',
            'OS X' => 'macOS',
            'macOS' => 'macOS',
            'iOS' => 'iOS',
            'AndroidOS' => 'Android',
            'Android' => 'Android',
            'Linux' => 'Linux',
            'Ubuntu' => 'Linux',
            'ChromeOS' => 'Other',
        ];
        
        return $osMap[$platform] ?? 'Other';
    }
    
    /**
     * Tarayıcı tespiti
     */
    protected static function detectBrowser(Agent $agent): string
    {
        return $agent->browser() ?? 'Unknown';
    }
    
    /**
     * Ziyaretçi hedefleme kurallarına uyuyor mu kontrol et
     */
    public static function matchesTargeting(array $visitorInfo, $template): bool
    {
        // Ülke kontrolü
        if (!self::matchesCountry($visitorInfo['country'], $template->targeting_countries)) {
            return false;
        }
        
        // Cihaz kontrolü
        if (!self::matchesDevice($visitorInfo['device'], $template->targeting_devices)) {
            return false;
        }
        
        // OS kontrolü
        if (!self::matchesOS($visitorInfo['os'], $template->targeting_os)) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Ziyaretçi AdCampaign targeting_rules dizisine uyuyor mu kontrol et (büyük/küçük harf duyarsız)
     */
    public static function matchesRules(array $visitorInfo, array $rules): bool
    {
        if (!self::matchesCountry($visitorInfo['country'] ?? null, $rules['countries'] ?? null)) {
            return false;
        }

        if (!self::matchesDevice($visitorInfo['device'] ?? 'Desktop', $rules['devices'] ?? null)) {
            return false;
        }

        if (!self::matchesOS($visitorInfo['os'] ?? 'Other', $rules['os'] ?? null)) {
            return false;
        }

        return true;
    }

    /**
     * Ülke eşleşmesi kontrolü (case-insensitive + ALL wildcard)
     */
    protected static function matchesCountry(?string $visitorCountry, ?array $targetCountries): bool
    {
        if (empty($targetCountries)) {
            return true;
        }

        $normalizedTargets = array_map(fn ($c) => strtoupper(trim((string) $c)), $targetCountries);

        if (in_array('ALL', $normalizedTargets, true)) {
            return true;
        }

        if ($visitorCountry === null || $visitorCountry === '') {
            return true; // Tespit edilemezse izin ver
        }

        return in_array(strtoupper(trim($visitorCountry)), $normalizedTargets, true);
    }
    
    /**
     * Cihaz eşleşmesi kontrolü (case-insensitive)
     */
    protected static function matchesDevice(string $visitorDevice, ?array $targetDevices): bool
    {
        if (empty($targetDevices)) {
            return true;
        }

        $normalizedTargets = array_map(fn ($d) => strtolower(trim((string) $d)), $targetDevices);
        return in_array(strtolower(trim($visitorDevice)), $normalizedTargets, true);
    }
    
    /**
     * OS eşleşmesi kontrolü (case-insensitive)
     */
    protected static function matchesOS(string $visitorOS, ?array $targetOS): bool
    {
        if (empty($targetOS)) {
            return true;
        }

        $normalizedTargets = array_map(fn ($o) => strtolower(trim((string) $o)), $targetOS);
        return in_array(strtolower(trim($visitorOS)), $normalizedTargets, true);
    }
}
