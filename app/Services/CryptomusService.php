<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CryptomusService
{
    protected $merchantId;
    protected $paymentKey;
    protected $baseUrl = 'https://api.cryptomus.com/v1';

    public function __construct()
    {
        $this->merchantId = config('services.cryptomus.merchant_id');
        $this->paymentKey = config('services.cryptomus.payment_key');
    }

    public function createPayment($amount, $orderId, $currency = 'USD')
    {
        if (!$this->merchantId || !$this->paymentKey) {
            throw new \Exception('Cryptomus credentials not configured.');
        }

        $data = [
            'amount' => number_format((float) $amount, 2, '.', ''),
            'currency' => $currency,
            'order_id' => (string) $orderId,
            'url_callback' => route('payment.cryptomus.callback'),
            'url_return' => route('user.ads.index'),
            'url_success' => route('user.ads.index'),
            'is_payment_multiple' => false,
            'lifetime' => 3600,
        ];

        $payload = json_encode($data, JSON_UNESCAPED_SLASHES);
        $sign = md5(base64_encode($payload) . $this->paymentKey);

        $response = Http::timeout(15)->withHeaders([
            'merchant' => $this->merchantId,
            'sign' => $sign,
            'Content-Type' => 'application/json',
        ])->withBody($payload, 'application/json')->post($this->baseUrl . '/payment');

        if ($response->successful()) {
            $result = $response->json();
            if (isset($result['result']['url'])) {
                return $result['result']['url'];
            }
        }

        Log::error('Cryptomus Payment Error: ' . $response->body());
        throw new \Exception('Failed to create payment via Cryptomus.');
    }

    /**
     * Timing-safe Cryptomus signature verification using raw decoded JSON payload
     * (before ConvertEmptyStringsToNull mutates "" into null).
     */
    public function validateSignature(array $data): bool
    {
        if (empty($this->paymentKey) || !isset($data['sign']) || !is_string($data['sign'])) {
            return false;
        }

        $sign = $data['sign'];
        unset($data['sign']);

        $hashUnescaped = md5(base64_encode(json_encode($data, JSON_UNESCAPED_UNICODE)) . $this->paymentKey);
        $hashStandard = md5(base64_encode(json_encode($data)) . $this->paymentKey);

        return hash_equals($hashUnescaped, $sign) || hash_equals($hashStandard, $sign);
    }
}
