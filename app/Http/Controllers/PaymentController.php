<?php

namespace App\Http\Controllers;

use App\Models\AdCampaign;
use App\Services\CryptomusService;
use App\Services\GumroadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    public function __construct(
        protected CryptomusService $cryptomusService,
        protected GumroadService $gumroadService
    ) {}

    public function cryptomusCallback(Request $request)
    {
        // Decode raw JSON body before ConvertEmptyStringsToNull mutates empty strings
        $rawContent = $request->getContent();
        $data = is_string($rawContent) && $rawContent !== ''
            ? (json_decode($rawContent, true) ?? $request->all())
            : $request->all();

        if (!$this->cryptomusService->validateSignature($data)) {
            Log::warning('Cryptomus invalid signature');
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        $orderId = $data['order_id'] ?? null;
        $status = $data['status'] ?? null;

        if (!$orderId) {
            return response()->json(['error' => 'Order ID missing'], 400);
        }

        $campaign = AdCampaign::find($orderId);
        if (!$campaign) {
            return response()->json(['error' => 'Campaign not found'], 404);
        }

        $expectedUsd = (float) (data_get($campaign->targeting_rules, 'paid_amount') ?? $campaign->budget ?? 0);
        $paidAmount = isset($data['amount']) ? (float) $data['amount'] : $expectedUsd;

        if (in_array($status, ['paid', 'paid_over', 'paid_late'], true)) {
            if ($expectedUsd > 0 && $paidAmount + 0.05 < $expectedUsd) {
                Log::warning("Cryptomus underpayment rejected for Campaign #{$campaign->id}", [
                    'expected' => $expectedUsd,
                    'paid' => $paidAmount,
                ]);
                return response()->json(['error' => 'Underpaid amount'], 400);
            }

            $uuid = $data['uuid'] ?? null;
            if ($uuid && AdCampaign::where('external_payment_id', $uuid)->where('id', '!=', $campaign->id)->exists()) {
                return response()->json(['error' => 'Duplicate payment ID'], 409);
            }

            $campaign->update([
                'payment_status' => 'paid',
                'payment_provider' => 'cryptomus',
                'external_payment_id' => $uuid,
                'is_active' => $campaign->approval_status === 'approved',
            ]);
            cache()->forget('admin_nav_pending_user_ads');
        } elseif (in_array($status, ['fail', 'cancel', 'system_fail', 'refund_process', 'wrong_amount'], true)) {
            $campaign->update([
                'payment_status' => 'failed',
                'is_active' => false,
            ]);
        }

        return response()->json(['status' => 'ok']);
    }

    public function gumroadCallback(Request $request)
    {
        $data = $request->all();
        $saleId = trim((string) ($data['sale_id'] ?? $data['purchase_id'] ?? ''));

        $campaignId = (int) ($this->gumroadService->extractCampaignId($data) ?: 0);
        if ($campaignId <= 0) {
            return response()->json(['error' => 'Campaign ID missing'], 400);
        }

        $campaign = AdCampaign::find($campaignId);
        if (!$campaign) {
            return response()->json(['error' => 'Campaign not found'], 404);
        }

        // Prevent replay attacks using the same Gumroad sale_id across multiple campaigns
        if ($saleId !== '' && AdCampaign::where('external_payment_id', $saleId)->where('id', '!=', $campaign->id)->exists()) {
            Log::warning("Gumroad sale_id replay blocked: {$saleId}");
            return response()->json(['error' => 'Duplicate sale_id'], 409);
        }

        $expectedUsd = (float) (data_get($campaign->targeting_rules, 'paid_amount') ?? $campaign->budget ?? 0);
        $verifiedSale = $this->gumroadService->verifySale($data, $campaign->id, $expectedUsd);
        if ($verifiedSale === false) {
            return response()->json(['error' => 'Invalid or underpaid webhook'], 403);
        }

        $refunded = !empty($verifiedSale['refunded']) || !empty($data['refunded']);
        $disputed = !empty($verifiedSale['disputed']) || !empty($data['disputed']);
        $chargebacked = !empty($verifiedSale['chargebacked']) || !empty($data['chargebacked']);

        if ($refunded || $disputed || $chargebacked) {
            $campaign->update([
                'payment_status' => 'failed',
                'payment_provider' => 'gumroad',
                'is_active' => false,
            ]);
            return response()->json(['status' => 'ok']);
        }

        $campaign->update([
            'payment_status' => 'paid',
            'payment_provider' => 'gumroad',
            'external_payment_id' => $saleId ?: null,
            'is_active' => $campaign->approval_status === 'approved',
        ]);
        cache()->forget('admin_nav_pending_user_ads');

        return response()->json(['status' => 'ok']);
    }
}
