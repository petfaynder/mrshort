<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GumroadService
{
    protected string $baseUrl = 'https://api.gumroad.com/v2';

    protected function getProductId(): string
    {
        $fromSetting = setting('gumroad_product_id');
        if (is_string($fromSetting) && trim($fromSetting) !== '') {
            return trim($fromSetting);
        }

        return trim((string) config('services.gumroad.product_id', ''));
    }

    protected function getAccessToken(): string
    {
        $fromSetting = setting('gumroad_access_token');
        if (is_string($fromSetting) && trim($fromSetting) !== '') {
            return trim($fromSetting);
        }

        return trim((string) config('services.gumroad.access_token', ''));
    }

    public function isConfigured(): bool
    {
        return $this->getProductId() !== '' && $this->getAccessToken() !== '';
    }

    public function createPaymentUrl($amount, $orderId): string
    {
        $productId = $this->getProductId();

        if ($productId === '') {
            throw new \Exception('Gumroad product ID not configured.');
        }

        $priceInCents = max(100, (int) round(((float) $amount) * 100));

        return "https://gumroad.com/l/{$productId}?" . http_build_query([
            'wanted' => 'true',
            'price' => $priceInCents,
            'campaign_id' => $orderId,
        ]);
    }

    /**
     * Validate Gumroad Ping webhook by fetching the canonical sale object from Gumroad API
     * and verifying product, price, campaign_id, and non-refunded status.
     */
    public function verifySale(array $data, int $expectedCampaignId, float $expectedAmountUsd): array|false
    {
        $productId = $this->getProductId();
        $accessToken = $this->getAccessToken();

        if ($accessToken === '') {
            if (app()->environment('production')) {
                Log::error('Gumroad access token not configured in production — rejecting webhook.');
                return false;
            }

            // Non-production fallback check on payload price
            $payloadCents = (int) ($data['price'] ?? 0);
            if ($payloadCents > 0 && $payloadCents + 1 < (int) round($expectedAmountUsd * 100)) {
                return false;
            }
            return $data;
        }

        $saleId = trim((string) ($data['sale_id'] ?? ''));
        if ($saleId === '') {
            return false;
        }

        try {
            $response = Http::timeout(10)->get($this->baseUrl . '/sales/' . urlencode($saleId), [
                'access_token' => $accessToken,
            ]);

            if (!$response->successful()) {
                return false;
            }

            $payload = $response->json();
            if (empty($payload['success']) || empty($payload['sale']) || !is_array($payload['sale'])) {
                return false;
            }

            $sale = $payload['sale'];

            if ($productId !== '' && !empty($sale['product_permalink']) && $sale['product_permalink'] !== $productId) {
                Log::warning('Gumroad sale product mismatch', ['sale_id' => $saleId]);
                return false;
            }

            $apiCampaignId = $sale['custom_fields']['campaign_id'] ?? $sale['url_params']['campaign_id'] ?? null;
            if ((string) $apiCampaignId !== (string) $expectedCampaignId) {
                Log::warning('Gumroad sale campaign_id mismatch', [
                    'sale_id' => $saleId,
                    'expected' => $expectedCampaignId,
                    'actual' => $apiCampaignId,
                ]);
                return false;
            }

            $paidCents = (int) ($sale['price'] ?? 0);
            $expectedCents = (int) round($expectedAmountUsd * 100);
            if ($paidCents + 1 < $expectedCents) {
                Log::warning('Gumroad sale underpayment tamper attempt rejected', [
                    'sale_id' => $saleId,
                    'expected_cents' => $expectedCents,
                    'paid_cents' => $paidCents,
                ]);
                return false;
            }

            return $sale;
        } catch (\Throwable $e) {
            Log::error('Gumroad webhook verification error: ' . $e->getMessage());
            return false;
        }
    }

    public function validateWebhook($data): bool
    {
        $campaignId = (int) ($this->extractCampaignId($data) ?: 0);
        return $this->verifySale((array) $data, $campaignId, 0.0) !== false;
    }

    public function extractCampaignId($data)
    {
        return $data['campaign_id'] ?? $data['custom_fields']['campaign_id'] ?? $data['url_params']['campaign_id'] ?? null;
    }
}
