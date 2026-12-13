<?php

namespace Tests\Feature;

use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Product;
use App\Models\SmsMessage;
use App\Models\User;
use App\Support\TextTango;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TextTangoSmsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.texttango.token' => 'test-token',
            'services.texttango.sender' => 'BubblePop',
            'services.texttango.base_url' => 'https://app.texttango.com/api/v2',
            'services.texttango.send_path' => 'campaigns',
            'services.texttango.admin_phone' => '0200000001',
        ]);
    }

    private function fakeSuccess(): void
    {
        Http::fake(['app.texttango.com/*' => Http::response(['data' => ['type' => 'campaigns', 'id' => 'cmp_1']], 201)]);
    }

    public function test_it_normalizes_ghana_numbers(): void
    {
        $this->assertSame('+233241234567', TextTango::normalize('024 123 4567'));
        $this->assertSame('+233241234567', TextTango::normalize('233241234567'));
        $this->assertSame('+233241234567', TextTango::normalize('+233 24 123 4567'));
        $this->assertNull(TextTango::normalize('12345'));
    }

    public function test_placing_an_order_texts_the_customer_and_the_shop(): void
    {
        $this->fakeSuccess();
        $product = Product::create(['name' => 'Blaster 10', 'slug' => 'blaster-10', 'price' => 149, 'stock' => 5]);
        $zone = DeliveryZone::create(['name' => 'Osu', 'eta' => 'Same day', 'fee' => 25, 'is_active' => true]);

        $this->post(route('cart.add', $product))->assertRedirect();
        $this->post(route('checkout.place'), [
            'customer_name' => 'Ama Mensah',
            'phone' => '024 123 4567',
            'delivery_zone_id' => $zone->id,
            'address' => '12 Oxford St',
            'payment_method' => 'momo',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $order = Order::firstOrFail();

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $r) => $r->url() === 'https://app.texttango.com/api/v2/campaigns'
            && $r->hasHeader('Authorization', 'Bearer test-token')
            && $r['from'] === 'BubblePop'
            && $r['to'] === ['+233241234567']
            && str_contains($r['body'], 'Hi Ama')
            && str_contains($r['body'], $order->code)
            && str_contains($r['body'], 'GHS 174.00'));
        Http::assertSent(fn (Request $r) => $r['to'] === ['+233200000001'] && str_contains($r['body'], 'New order '.$order->code));
    }

    public function test_changing_status_texts_the_customer_once(): void
    {
        $this->fakeSuccess();
        $order = Order::create([
            'code' => 'BB-TEST01', 'customer_name' => 'Kofi', 'phone' => '0551234567', 'address' => 'Spintex',
            'zone_name' => 'Spintex', 'payment_method' => 'cod', 'subtotal' => 89, 'delivery_fee' => 30, 'total' => 119,
        ]);
        $admin = User::factory()->create();

        $this->actingAs($admin)->patch(route('dashboard.orders.status', $order), ['status' => 'out_for_delivery'])->assertRedirect();
        Http::assertSent(fn (Request $r) => $r['to'] === ['+233551234567'] && str_contains($r['body'], 'on the way'));

        // Saving the same status again must not send a second text.
        $this->actingAs($admin)->patch(route('dashboard.orders.status', $order), ['status' => 'out_for_delivery']);
        Http::assertSentCount(1);
    }

    public function test_sms_failures_never_break_checkout(): void
    {
        Http::fake(['app.texttango.com/*' => Http::response(['errors' => [['detail' => 'Insufficient balance']]], 402)]);

        $this->assertFalse(TextTango::send('0241234567', 'hello'));
    }

    public function test_without_a_token_nothing_is_sent(): void
    {
        $this->fakeSuccess();
        config(['services.texttango.token' => null]);

        $this->assertFalse(TextTango::send('0241234567', 'hello'));
        Http::assertNothingSent();
    }

    private function order(): Order
    {
        return Order::create([
            'code' => 'BB-TEST02', 'customer_name' => 'Kofi', 'phone' => '0551234567', 'address' => 'Spintex',
            'zone_name' => 'Spintex', 'payment_method' => 'cod', 'subtotal' => 89, 'delivery_fee' => 30, 'total' => 119,
        ]);
    }

    public function test_order_texts_are_logged_with_their_outcome(): void
    {
        $this->fakeSuccess();
        $order = $this->order();

        $this->actingAs(User::factory()->create())
            ->patch(route('dashboard.orders.status', $order), ['status' => 'confirmed']);

        $sms = SmsMessage::sole();
        $this->assertSame($order->id, $sms->order_id);
        $this->assertSame('sent', $sms->status);
        $this->assertSame('cmp_1', $sms->provider_id);
        $this->assertSame(1, $sms->attempts);
        $this->assertNotNull($sms->sent_at);

        $this->get(route('dashboard.orders.show', $order))->assertOk()->assertSee('SMS messages')->assertSee('is confirmed');
        $this->get(route('dashboard.sms'))->assertOk()->assertSee('BB-TEST02');
    }

    public function test_failed_texts_keep_the_provider_error(): void
    {
        Http::fake(['app.texttango.com/*' => Http::response(['errors' => [['detail' => 'Insufficient balance']]], 402)]);
        $order = $this->order();

        $this->actingAs(User::factory()->create())
            ->patch(route('dashboard.orders.status', $order), ['status' => 'delivered']);

        $sms = SmsMessage::sole();
        $this->assertSame('failed', $sms->status);
        $this->assertStringContainsString('Insufficient balance', $sms->error);
    }

    public function test_admin_can_resend_a_failed_text(): void
    {
        $order = $this->order();
        $sms = SmsMessage::record('0551234567', 'Your order is on the way', 'Order Out for delivery', $order);
        $sms->forceFill(['status' => 'failed', 'error' => 'HTTP 500: boom', 'attempts' => 1])->save();
        $this->fakeSuccess();

        $this->actingAs(User::factory()->create())
            ->post(route('dashboard.sms.resend', $sms))
            ->assertRedirect()->assertSessionHas('status');

        Http::assertSent(fn (Request $r) => $r['to'] === ['+233551234567'] && $r['body'] === 'Your order is on the way');
        $sms->refresh();
        $this->assertSame('sent', $sms->status);
        $this->assertSame(2, $sms->attempts);
        $this->assertNull($sms->error);
    }

    public function test_guests_cannot_resend(): void
    {
        $this->fakeSuccess();
        $sms = SmsMessage::record('0551234567', 'hi', 'Test');

        $this->post(route('dashboard.sms.resend', $sms))->assertRedirect(route('login'));
        Http::assertNothingSent();
    }
}
