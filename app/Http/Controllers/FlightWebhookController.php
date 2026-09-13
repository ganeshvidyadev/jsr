<?php

namespace App\Http\Controllers;

use App\Services\FlightPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FlightWebhookController extends Controller
{
    public function __invoke(Request $request, FlightPaymentService $payments): JsonResponse
    {
        $secret = config('services.razorpay.webhook_secret');
        abort_unless(is_string($secret) && $secret !== '', 503, 'Webhook verification is not configured.');
        $signature = (string) $request->header('X-Razorpay-Signature');
        abort_unless(hash_equals(hash_hmac('sha256', $request->getContent(), $secret), $signature), 401);
        $eventId = (string) $request->header('X-Razorpay-Event-Id');
        abort_unless($eventId !== '' && strlen($eventId) <= 255, 422);
        $event = json_decode($request->getContent(), true);
        abort_unless(is_array($event), 422);
        $payments->webhook($eventId, $event);

        return response()->json(['received' => true]);
    }
}
