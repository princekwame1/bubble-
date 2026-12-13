<?php

namespace Tests\Feature;

use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaystackPaymentTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'sk_test_secret';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.paystack.secret_key' => self::SECRET, 'services.texttango.token' => null]);
    }

    private function fakePaystack(string $verifyStatus = 'success', ?int $verifyAmount = null): void
    {
        Http::fake(function (Request $request) use ($verifyStatus, $verifyAmount) {
            if (str_ends_with($request->url(), '/transaction/initialize')) {
                return Http::response(['status' => true, 'data' => [
                    'authorization_url' => 'https://checkout.paystack.com/abc123',
                    'reference' => $request['reference'],
                ]]);
            }
            if (str_contains($request->url(), '/transaction/verify/')) {
                $reference = rawurldecode(basename(parse_url($request->url(), PHP_URL_PATH)));
                $order = Order::firstOrFail();

                return Http::response(['status' => true, 'data' => [
                    'reference' => $reference,
                    'status' => $verifyStatus,
                    'amount' => $verifyAmount ?? (int) round($order->total * 100),
                    'currency' => 'GHS',
                    'metadata' => ['order_code' => $order->code],
                ]]);
            }

            return Http::response([], 404);
        });
    }

    private function placeMomoOrder()
    {
        $product = Product::create(['name' => 'Blaster 10', 'slug' => 'blaster-10', 'price' => 149, 'stock' => 5]);
        $zone = DeliveryZone::create(['name' => 'Osu', 'eta' => 'Same day', 'fee' => 25, 'is_active' => true]);

        $this->post(route('cart.add', $product));

        return $this->post(route('checkout.place'), [
            'customer_name' => 'Ama Mensah',
            'phone' => '0241234567',
            'delivery_zone_id' => $zone->id,
            'address' => '12 Oxford St',
            'payment_method' => 'momo',
        ]);
    }

    public function test_momo_checkout_sends_the_customer_to_paystack_mobile_money(): void
    {
        $this->fakePaystack();

        $this->placeMomoOrder()->assertRedirect('https://checkout.paystack.com/abc123');

        $order = Order::firstOrFail();
        $this->assertNotNull($order->payment_reference);
        $this->assertSame('unpaid', $order->payment_status);

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/transaction/initialize')
            && $r->hasHeader('Authorization', 'Bearer '.self::SECRET)
            && $r['amount'] === 17400
            && $r['currency'] === 'GHS'
            && $r['channels'] === ['mobile_money']
            && $r['email'] === '0241234567@'.config('services.paystack.email_domain')
            && $r['reference'] === $order->payment_reference);
    }

    public function test_callback_marks_the_order_paid_only_after_verifying(): void
    {
        $this->fakePaystack();
        $this->placeMomoOrder();
        $order = Order::firstOrFail();

        $this->get(route('payment.callback', ['reference' => $order->payment_reference]))
            ->assertRedirect(route('track', $order))->assertSessionHas('paid');

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('confirmed', $order->status);
        $this->assertNotNull($order->paid_at);
    }

    public function test_wrong_amount_or_failed_payment_is_not_marked_paid(): void
    {
        $this->fakePaystack('success', 100); // only GH₵ 1 paid
        $this->placeMomoOrder();
        $order = Order::firstOrFail();

        $this->get(route('payment.callback', ['reference' => $order->payment_reference]))->assertSessionHas('pay_error');
        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

    public function test_signed_webhook_settles_the_order_and_bad_signatures_are_rejected(): void
    {
        $this->fakePaystack();
        $this->placeMomoOrder();
        $order = Order::firstOrFail();

        $payload = json_encode(['event' => 'charge.success', 'data' => ['reference' => $order->payment_reference]]);

        $this->call('POST', route('payment.webhook'), [], [], [], ['HTTP_X_PAYSTACK_SIGNATURE' => 'forged', 'CONTENT_TYPE' => 'application/json'], $payload)
            ->assertStatus(401);
        $this->assertSame('unpaid', $order->fresh()->payment_status);

        $signature = hash_hmac('sha512', $payload, self::SECRET);
        $this->call('POST', route('payment.webhook'), [], [], [], ['HTTP_X_PAYSTACK_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json'], $payload)
            ->assertOk();
        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_unpaid_order_shows_pay_now_and_can_retry(): void
    {
        $this->fakePaystack();
        $this->placeMomoOrder();
        $order = Order::firstOrFail();
        $first = $order->payment_reference;

        $this->get(route('track', $order))->assertSee('Pay now with Mobile Money');
        $this->post(route('payment.pay', $order))->assertRedirect('https://checkout.paystack.com/abc123');
        $this->assertNotSame($first, $order->fresh()->payment_reference);

        // The first attempt succeeding late (via webhook) still settles the order.
        $payload = json_encode(['event' => 'charge.success', 'data' => ['reference' => $first]]);
        $this->call('POST', route('payment.webhook'), [], [], [], ['HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $payload, self::SECRET), 'CONTENT_TYPE' => 'application/json'], $payload);
        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_cash_on_delivery_does_not_touch_paystack(): void
    {
        $this->fakePaystack();
        $product = Product::create(['name' => 'Mini Pop', 'slug' => 'mini-pop', 'price' => 89, 'stock' => 5]);
        $zone = DeliveryZone::create(['name' => 'Osu', 'eta' => 'Same day', 'fee' => 25, 'is_active' => true]);
        $this->post(route('cart.add', $product));

        $this->post(route('checkout.place'), [
            'customer_name' => 'Kofi', 'phone' => '0551234567', 'delivery_zone_id' => $zone->id,
            'address' => 'Spintex', 'payment_method' => 'cod',
        ])->assertRedirect(route('track', Order::firstOrFail()));

        Http::assertNothingSent();
    }
}
