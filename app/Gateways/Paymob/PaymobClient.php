<?php

namespace App\Gateways\Paymob;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PaymobClient
{
    public function __construct(protected array $config)
    {
    }

    public function isConfigured(): bool
    {
        return !empty($this->config['api_key'])
            && !empty($this->config['integration_id'])
            && !empty($this->config['iframe_id']);
    }

    public function authToken(): string
    {
        $cacheKey = 'paymob:auth_token:' . md5((string) $this->config['api_key']);

        return Cache::remember($cacheKey, now()->addMinutes(45), function () {
            $response = $this->client()->post('/api/auth/tokens', [
                'api_key' => $this->config['api_key'],
            ]);

            $this->ensureSuccessful($response, 'Paymob authentication failed');

            $token = $response->json('token');

            if (!$token) {
                throw new RuntimeException('Paymob did not return an authentication token.');
            }

            return $token;
        });
    }

    public function createOrder(Order $order, Payment $payment): array
    {
        $response = $this->client()->post('/api/ecommerce/orders', [
            'auth_token' => $this->authToken(),
            'delivery_needed' => false,
            'amount_cents' => $this->amountCents($payment->amount),
            'currency' => $payment->currency,
            'merchant_order_id' => $order->number . '-' . $payment->reference,
            'items' => $order->items->map(fn ($item) => [
                'name' => $item->product_title,
                'amount_cents' => $this->amountCents($item->unit_price),
                'description' => $item->sku,
                'quantity' => $item->quantity,
            ])->values()->all(),
        ]);

        $this->ensureSuccessful($response, 'Paymob order creation failed');

        $data = $response->json();

        if (empty($data['id'])) {
            throw new RuntimeException('Paymob did not return an order id.');
        }

        return $data;
    }

    public function requestPaymentKey(Order $order, Payment $payment, string $providerOrderId): array
    {
        $shipping = $order->shippingAddress;
        $nameParts = $this->splitName($order->customer_name);

        $response = $this->client()->post('/api/acceptance/payment_keys', [
            'auth_token' => $this->authToken(),
            'amount_cents' => $this->amountCents($payment->amount),
            'expiration' => 3600,
            'order_id' => $providerOrderId,
            'currency' => $payment->currency,
            'integration_id' => (int) $this->config['integration_id'],
            'billing_data' => [
                'first_name' => $nameParts['first'],
                'last_name' => $nameParts['last'],
                'email' => $order->customer_email ?: 'customer@example.com',
                'phone_number' => $order->customer_phone,
                'street' => $shipping->street ?? 'NA',
                'building' => $shipping->building ?: 'NA',
                'floor' => 'NA',
                'apartment' => $shipping->apartment ?: 'NA',
                'city' => $shipping->city ?? 'NA',
                'state' => $shipping->area ?: 'NA',
                'country' => $shipping->country ?? 'EG',
                'postal_code' => $shipping->postal_code ?: 'NA',
                'shipping_method' => 'NA',
            ],
        ]);

        $this->ensureSuccessful($response, 'Paymob payment key request failed');

        $data = $response->json();

        if (empty($data['token'])) {
            throw new RuntimeException('Paymob did not return a payment token.');
        }

        return $data;
    }

    public function iframeUrl(string $paymentToken): string
    {
        return rtrim($this->config['base_url'], '/')
            . '/api/acceptance/iframes/' . $this->config['iframe_id']
            . '?payment_token=' . urlencode($paymentToken);
    }

    public function fetchTransaction(string $transactionId): array
    {
        $response = $this->client()->get('/api/acceptance/transactions/' . urlencode($transactionId), [
            'auth_token' => $this->authToken(),
        ]);

        $this->ensureSuccessful($response, 'Paymob transaction fetch failed');

        return $response->json() ?? [];
    }

    public function refund(string $transactionId, int $amountCents): array
    {
        $response = $this->client()->post('/api/acceptance/refunds', [
            'auth_token' => $this->authToken(),
            'transaction_id' => $transactionId,
            'amount_cents' => $amountCents,
        ]);

        $this->ensureSuccessful($response, 'Paymob refund failed');

        return $response->json() ?? [];
    }

    public function amountCents(float $amount): int
    {
        return (int) round($amount * 100);
    }

    public function splitName(string $name): array
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];

        if (count($parts) <= 1) {
            return ['first' => $name ?: 'Customer', 'last' => 'Customer'];
        }

        $first = array_shift($parts);

        return ['first' => $first, 'last' => implode(' ', $parts) ?: 'Customer'];
    }

    protected function client()
    {
        return Http::baseUrl(rtrim($this->config['base_url'], '/'))
            ->acceptJson()
            ->asJson()
            ->timeout((int) ($this->config['timeout'] ?? 20));
    }

    protected function ensureSuccessful(Response $response, string $message): void
    {
        if ($response->failed()) {
            throw new RuntimeException($message . ' (' . $response->status() . '): ' . $response->body());
        }
    }
}
