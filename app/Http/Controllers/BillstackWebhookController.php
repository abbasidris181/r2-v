<?php

namespace App\Http\Controllers;

use App\BillstackClient;
use App\BillstackFundingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use JsonException;

class BillstackWebhookController extends Controller
{
    public function __invoke(Request $request, BillstackClient $client, BillstackFundingService $funding): JsonResponse
    {
        abort_unless($client->available(), 503, 'BillStack is unavailable.');

        $body = $request->getContent();
        abort_if(strlen($body) > 262144, 413);
        $timestamp = $request->header('X-Wiaxy-Timestamp');
        $signature = $request->header('X-Wiaxy-Signature-256');
        abort_unless(is_string($timestamp) && preg_match('/\A[0-9]{1,11}\z/', $timestamp)
            && abs(now()->timestamp - (int) $timestamp) <= 300
            && is_string($signature) && preg_match('/\A[a-f0-9]{64}\z/i', $signature)
            && hash_equals(hash_hmac('sha256', $timestamp.'.'.$body, $client->secret()), strtolower($signature)), 401, 'Invalid signature.');

        try {
            $event = json_decode($body, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            abort(400, 'Invalid JSON.');
        }
        abort_unless(is_array($event) && is_string($event['event'] ?? null), 400);
        if ($event['event'] === 'PAYMENT_NOTIFICATION') {
            $data = $event['data'] ?? null;
            abort_unless(is_array($data) && is_string($data['type'] ?? null), 400);
            if ($data['type'] === 'RESERVED_ACCOUNT_TRANSACTION') {
                $funding->credit($data);
            }
        }

        return response()->json(['status' => true, 'message' => 'successful']);
    }
}
