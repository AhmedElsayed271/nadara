<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymobWebhookTest extends TestCase
{
    use RefreshDatabase;

    protected Order $order;
    protected Payment $payment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationViewPath::class,
        ]);

        config([
            'payments.paymob.hmac_secret' => 'test-hmac-secret',
            'payments.paymob.refunds_enabled' => true,
        ]);

        $this->order = Order::create([
            'number' => 'ORD-TEST-1',
            'status' => Order::STATUS_PENDING_PAYMENT,
            'payment_status' => Order::PAYMENT_PENDING,
            'customer_name' => 'Jane Doe',
            'customer_phone' => '01000000000',
            'subtotal' => 100,
            'shipping_total' => 0,
            'tax_total' => 0,
            'grand_total' => 100,
            'currency' => 'EGP',
            'placed_at' => now(),
        ]);

        $this->payment = Payment::create([
            'order_id' => $this->order->id,
            'provider' => 'paymob',
            'reference' => 'PAY-TEST-1',
            'status' => Payment::STATUS_PENDING,
            'amount' => 100,
            'currency' => 'EGP',
            'expires_at' => now()->addMinutes(30),
        ]);
    }

    public function test_valid_paymob_webhook_marks_payment_paid_and_is_idempotent()
    {
        $payload = $this->signedPayload();

        $this->postJson('/payments/paymob/webhook', $payload)
            ->assertOk()
            ->assertExactJson(['received' => true]);

        $this->assertSame(Payment::STATUS_PAID, $this->payment->fresh()->status);
        $this->assertSame(Order::PAYMENT_PAID, $this->order->fresh()->payment_status);
        $this->assertSame(Order::STATUS_PROCESSING, $this->order->fresh()->status);

        // Replaying the same webhook must not create a second event or side-effects.
        $this->postJson('/payments/paymob/webhook', $payload)
            ->assertOk()
            ->assertExactJson(['received' => true]);

        $this->assertSame(1, PaymentWebhookEvent::query()->count());
        $this->assertSame(1, $this->order->statusHistories()->where('status', Order::STATUS_PROCESSING)->count());
    }

    public function test_webhook_with_invalid_hmac_is_rejected()
    {
        $payload = $this->signedPayload();
        $payload['hmac'] = 'invalid-signature';

        $this->postJson('/payments/paymob/webhook', $payload)
            ->assertStatus(400)
            ->assertExactJson(['received' => false]);

        $this->assertSame(Payment::STATUS_PENDING, $this->payment->fresh()->status);
        $this->assertSame(0, PaymentWebhookEvent::query()->count());
    }

    protected function signedPayload(): array
    {
        $obj = [
            'amount_cents' => 10000,
            'created_at' => '2026-12-13 10:00:00',
            'currency' => 'EGP',
            'error_occured' => false,
            'has_parent_transaction' => false,
            'id' => 999001,
            'integration_id' => 4321,
            'is_3d_secure' => true,
            'is_auth' => false,
            'is_capture' => false,
            'is_refunded' => false,
            'is_standalone_payment' => true,
            'is_voided' => false,
            'order' => [
                'id' => 555,
                'merchant_order_id' => 'ORDER-PAY-TEST-1',
            ],
            'owner' => 77,
            'source_data' => [
                'pan' => '1234',
                'sub_type' => 'MasterCard',
                'type' => 'card',
            ],
            'success' => true,
        ];

        $concatenated = '';

        foreach (config('payments.paymob.hmac_fields') as $field) {
            $value = data_get($obj, $field);

            if (is_bool($value)) {
                $value = $value ? 'true' : 'false';
            }

            $concatenated .= (string) $value;
        }

        return [
            'obj' => $obj,
            'hmac' => hash_hmac('sha512', $concatenated, 'test-hmac-secret'),
        ];
    }
}
