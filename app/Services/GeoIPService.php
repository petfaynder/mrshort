<?php

namespace App\Services;

use App\Models\Country;
use GeoIp2\Database\Reader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class GeoIPService
{
    /**
     * Resolve visitor 2-letter ISO country code using Cloudflare CF-IPCountry header first,
     * falling back to local MaxMind GeoLite2-Country.mmdb databases.
     */
    public function detectCountryCode(?Request $request = null, ?string $ip = null): ?string
    {
        $request = $request ?: request();
        $ip = $ip ?: $request?->ip();

        if ($request) {
            $cfCountry = strtoupper(trim((string) $request->header('CF-IPCountry', '')));
            if (preg_match('/^[A-Z]{2}$/', $cfCountry) && !in_array($cfCountry, ['XX', 'T1'], true)) {
                return $cfCountry;
            }
        }

        if (!$ip || in_array($ip, ['127.0.0.1', '::1'], true)) {
            return null;
        }

        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return null;
        }

        $candidatePaths = [
            storage_path('app/private/geoip/GeoLite2-Country.mmdb'),
            storage_path('app/geoip/GeoLite2-Country.mmdb'),
            base_path('database/geoip/GeoLite2-Country.mmdb'),
        ];

        foreach ($candidatePaths as $dbPath) {
            if (is_file($dbPath)) {
                try {
                    $reader = new Reader($dbPath);
                    $record = $reader->country($ip);
                    $iso = strtoupper((string) ($record->country->isoCode ?? ''));
                    $reader->close();
                    if (preg_match('/^[A-Z]{2}$/', $iso)) {
                        return $iso;
                    }
                } catch (\Throwable $e) {
                    // Ignore lookup failure for unmapped IP blocks
                }
            }
        }

        return null;
    }

    /**
     * Check whether the request comes from Tor exit nodes (Cloudflare T1) or known proxy indicator.
     */
    public function isTorOrAnonymousProxy(?Request $request = null): bool
    {
        $request = $request ?: request();
        if (!$request) {
            return false;
        }

        return strtoupper(trim((string) $request->header('CF-IPCountry', ''))) === 'T1';
    }

    /**
     * Return full country metadata array (country_code, country_id, country_name, is_tor).
     */
    public function getCountryInfo(?string $ip = null, ?Request $request = null): array
    {
        $request = $request ?: request();
        $iso = $this->detectCountryCode($request, $ip);
        $isTor = $this->isTorOrAnonymousProxy($request);

        if (!$iso) {
            return [
                'country_code' => null,
                'country_id' => null,
                'country_name' => null,
                'is_tor' => $isTor,
            ];
        }

        $country = Cache::remember("geo_country_row:{$iso}", 3600, function () use ($iso) {
            return Country::where('iso_code', $iso)->first();
        });

        return [
            'country_code' => $iso,
            'country_id' => $country?->id,
            'country_name' => $country?->name,
            'is_tor' => $isTor,
        ];
    }
}
