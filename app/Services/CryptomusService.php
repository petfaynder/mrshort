<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CryptomusService
{
    protected string $baseUrl = 'https://api.cryptomus.com/v1';

    protected function getMerchantId(): string
    {
        $fromSetting = setting('cryptomus_merchant_id');
        if (is_string($fromSetting) && trim($fromSetting) !== '') {
            return trim($fromSetting);
        }

        return trim((string) config('services.cryptomus.merchant_id', ''));
    }

    protected function getPaymentKey(): string
    {
        $fromApiKey = setting('cryptomus_api_key');
        if (is_string($fromApiKey) && trim($fromApiKey) !== '') {
            return trim($fromApiKey);
        }

        $fromPaymentKey = setting('cryptomus_payment_key');
        if (is_string($fromPaymentKey) && trim($fromPaymentKey) !== '') {
            return trim($fromPaymentKey);
        }

        return trim((string) config('services.cryptomus.payment_key', ''));
    }

    public function isConfigured(): bool
    {
        return $this->getMerchantId() !== '' && $this->getPaymentKey() !== '';
    }

    public function createPayment($amount, $orderId, $currency = 'USD')
    {
        $merchantId = $this->getMerchantId();
        $paymentKey = $this->getPaymentKey();

        if ($merchantId === '' || $paymentKey === '') {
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
        $sign = md5(base64_encode($payload) . $paymentKey);

        $response = Http::timeout(15)->withHeaders([
            'merchant' => $merchantId,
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
        $paymentKey = $this->getPaymentKey();

        if ($paymentKey === '' || !isset($data['sign']) || !is_string($data['sign'])) {
            return false;
        }

        $sign = $data['sign'];
        unset($data['sign']);

        $hashUnescaped = md5(base64_encode(json_encode($data, JSON_UNESCAPED_UNICODE)) . $paymentKey);
        $hashStandard = md5(base64_encode(json_encode($data)) . $paymentKey);

        return hash_equals($hashUnescaped, $sign) || hash_equals($hashStandard, $sign);
    }
}
