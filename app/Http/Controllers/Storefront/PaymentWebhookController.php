<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Services\Payments\PaymentService;
use Illuminate\Http\Request;
use Throwable;

class PaymentWebhookController extends Controller
{
    public function handle(Request $request, string $provider, PaymentService $payments)
    {
        try {
            $payments->verifyWebhook($provider, $request);

            return response()->json(['received' => true]);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json(['received' => false], 400);
        }
    }
}
