<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationViewPath::class,
        ]);

        Setting::create([
            'site_name' => 'Souqly',
            'date_format' => 'Y-m-d',
            'time_zone' => 'Africa/Cairo',
            'currency' => 'EGP',
            'currency_symbol' => 'EGP',
            'flat_shipping_fee' => 50,
            'free_shipping_threshold' => 500,
            'vat_rate' => 0,
        ]);

        $vendor = Vendor::create([
            'name' => 'Test Vendor',
            'slug' => 'test-vendor',
            'status' => Vendor::STATUS_ACTIVE,
        ]);

        $this->product = Product::create([
            'vendor_id' => $vendor->id,
            'title' => 'Test Product',
            'slug' => 'test-product',
            'description' => 'A test product',
            'price' => 100,
            'quantity' => 10,
            'status' => Product::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
        ]);
    }

    public function test_guest_can_add_to_cart_and_checkout_with_cod()
    {
        $this->post('/ar/cart/' . $this->product->id, ['quantity' => 2])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('cart_items', [
            'product_id' => $this->product->id,
            'quantity' => 2,
        ]);

        $response = $this->post('/ar/checkout', [
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'phone' => '01000000000',
            'email' => 'jane@example.com',
            'country' => 'Egypt',
            'city' => 'Cairo',
            'area' => 'Nasr City',
            'street' => 'Makram Ebeid',
            'building' => '10',
            'apartment' => '3',
            'payment_method' => 'cod',
        ]);

        $location = $response->headers->get('Location');
        $this->assertNotNull($location);
        $this->assertStringContainsString('/checkout/success/', $location);

        $order = Order::query()->where('customer_phone', '01000000000')->firstOrFail();

        $this->assertSame(Order::STATUS_PROCESSING, $order->status);
        $this->assertEqualsWithDelta(250.0, (float) $order->grand_total, 0.01);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $this->product->id,
            'quantity' => 2,
        ]);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'provider' => 'cod',
            'status' => Payment::STATUS_PROCESSING,
        ]);
        $this->assertDatabaseMissing('cart_items', ['product_id' => $this->product->id]);

        $this->get($location)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Checkout/Success')
                ->has('order.items', 1)
                ->where('order.number', $order->number)
            );
    }

    public function test_cart_rejects_quantity_above_available_stock()
    {
        $this->post('/ar/cart/' . $this->product->id, ['quantity' => 999])
            ->assertSessionHasErrors('quantity');

        $this->assertDatabaseMissing('cart_items', ['product_id' => $this->product->id]);
    }
}
