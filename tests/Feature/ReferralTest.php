<?php

namespace Tests\Feature;

use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Product;
use App\Models\ReferralWithdrawal;
use App\Models\Referrer;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReferralTest extends TestCase
{
    use RefreshDatabase;

    private DeliveryZone $zone;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.texttango.token' => null]);
        $this->zone = DeliveryZone::create(['name' => 'Osu', 'eta' => 'Same day', 'fee' => 25, 'is_active' => true]);
    }

    private function referrer(string $phone = '0201112222'): Referrer
    {
        return Referrer::forCustomer('Kofi Boateng', $phone);
    }

    private function checkout(array $overrides = [])
    {
        $product = Product::firstOrCreate(['slug' => 'blaster-10'], ['name' => 'Blaster 10', 'price' => 100, 'stock' => 50]);
        $this->post(route('cart.add', $product));

        return $this->post(route('checkout.place'), $overrides + [
            'customer_name' => 'Ama Mensah',
            'phone' => '0241234567',
            'delivery_zone_id' => $this->zone->id,
            'address' => '12 Oxford St',
            'payment_method' => 'cod',
        ]);
    }

    /** The one-time code from the last SMS we "sent" (TextTango is off in tests, but the SMS is logged). */
    private function lastCode(): string
    {
        $body = \App\Models\SmsMessage::where('label', \App\Support\TextTango::OTP_LABEL)->latest('id')->firstOrFail()->body;
        preg_match('/\b(\d{6})\b/', $body, $m);

        return $m[1];
    }

    private function deliver(Order $order): void
    {
        $this->actingAs(User::factory()->create())
            ->patch(route('dashboard.orders.status', $order), ['status' => 'delivered']);
    }

    public function test_friends_get_no_discount_by_default_but_the_referrer_still_earns(): void
    {
        $ref = $this->referrer();
        $this->checkout(['referral_code' => $ref->code])->assertSessionHasNoErrors();

        $order = Order::firstOrFail();
        $this->assertEquals(0, $order->discount);
        $this->assertEquals(125, $order->total);                  // 100 + 25 delivery
        $this->assertEquals(5, $order->referral_reward);
        $this->assertSame($ref->id, $order->referrer_id);

        $this->get('/')->assertOk()->assertDontSee('Friends get');
        $this->get(route('checkout'))->assertDontSee('Friends of BubblePop customers get');
    }

    public function test_a_shared_link_applies_the_friend_discount_and_a_pending_reward(): void
    {
        Setting::put('referral.discount_value', '5');
        $ref = $this->referrer();

        $this->get('/?ref='.strtolower($ref->code))->assertSessionHas('ref', $ref->code);
        $this->checkout(['referral_code' => $ref->code])->assertSessionHasNoErrors();

        $order = Order::firstOrFail();
        $this->assertEquals(5, $order->discount);                 // 5% of 100
        $this->assertEquals(120, $order->total);                  // 100 - 5 + 25
        $this->assertEquals(5, $order->referral_reward);
        $this->assertSame('pending', $order->referral_status);
        $this->assertSame($ref->id, $order->referrer_id);
    }

    public function test_fixed_amounts_from_the_dashboard_are_used(): void
    {
        Setting::put('referral.discount_type', 'fixed');
        Setting::put('referral.discount_value', '15');
        Setting::put('referral.reward_type', 'fixed');
        Setting::put('referral.reward_value', '12');

        $this->checkout(['referral_code' => $this->referrer()->code]);

        $order = Order::firstOrFail();
        $this->assertEquals(15, $order->discount);
        $this->assertEquals(12, $order->referral_reward);
    }

    public function test_an_unknown_code_is_rejected(): void
    {
        $this->checkout(['referral_code' => 'NOPE1234'])->assertSessionHasErrors('referral_code');
        $this->assertSame(0, Order::count());
    }

    public function test_no_discount_for_your_own_code_or_a_returning_customer(): void
    {
        $ref = $this->referrer('0241234567');
        $this->checkout(['referral_code' => $ref->code]);
        $this->assertNull(Order::firstOrFail()->referrer_id);

        $other = $this->referrer('0209998888');
        $this->checkout(['referral_code' => $other->code]); // same customer, second order
        $this->assertNull(Order::latest('id')->firstOrFail()->referrer_id);
        $this->assertEquals(0, Order::sum('discount'));
    }

    public function test_reward_is_earned_on_delivery_and_voided_on_cancel(): void
    {
        $ref = $this->referrer();
        $this->checkout(['referral_code' => $ref->code]);
        $order = Order::firstOrFail();

        $this->assertEquals(0, $ref->balance());
        $this->deliver($order);
        $this->assertSame('earned', $order->fresh()->referral_status);
        $this->assertEquals(5, $ref->balance());

        $this->patch(route('dashboard.orders.status', $order), ['status' => 'cancelled']);
        $this->assertSame('void', $order->fresh()->referral_status);
        $this->assertEquals(0, $ref->balance());
    }

    public function test_new_customers_create_an_account_after_confirming_their_phone_by_sms(): void
    {
        $pw = ['password' => 'bubbles1', 'password_confirmation' => 'bubbles1'];
        $this->post(route('refer.register'), ['phone' => '0201112222'] + $pw)->assertSessionHasErrors('name');
        $this->post(route('refer.register'), ['name' => 'Kofi', 'phone' => '0201112222', 'password' => 'bubbles1', 'password_confirmation' => 'nope'])->assertSessionHasErrors('password');
        $this->post(route('refer.register'), ['name' => 'Kofi', 'phone' => '+233 20 111 2222'] + $pw)->assertRedirect(route('refer', ['mode' => 'verify']));

        // Nothing is saved, and nobody is signed in, until the code is entered.
        $this->assertNull(Referrer::where('phone', '0201112222')->first());
        $this->assertNull(session('referrer_id'));
        $sms = \App\Models\SmsMessage::where('label', \App\Support\TextTango::OTP_LABEL)->sole();
        $this->assertSame('0201112222', $sms->to);
        $this->get(route('refer', ['mode' => 'verify']))->assertOk()->assertSee('0201112222');

        $code = $this->lastCode();
        $wrong = $code === '000000' ? '111111' : '000000';
        $this->post(route('refer.verify'), ['code' => $wrong])->assertSessionHasErrors('code');
        $this->assertNull(session('referrer_id'));

        $this->post(route('refer.verify'), ['code' => $code])->assertRedirect(route('earn'));
        $referrer = Referrer::where('phone', '0201112222')->firstOrFail();
        $this->assertSame('Kofi', $referrer->name);
        $this->assertTrue(Hash::check('bubbles1', $referrer->password));
        $this->get(route('earn'))->assertOk()->assertSee($referrer->code);

        $this->post(route('refer.verify'), ['code' => $code])->assertRedirect(route('refer')); // a code works once
    }

    public function test_too_many_wrong_codes_cancel_the_sign_up(): void
    {
        $this->post(route('refer.register'), ['name' => 'Kofi', 'phone' => '0201112222', 'password' => 'bubbles1', 'password_confirmation' => 'bubbles1']);
        $code = $this->lastCode();
        $wrong = $code === '000000' ? '111111' : '000000';

        foreach (range(1, 5) as $i) {
            $this->post(route('refer.verify'), ['code' => $wrong]);
        }

        $this->post(route('refer.verify'), ['code' => $code])->assertRedirect(route('refer'));
        $this->assertNull(Referrer::where('phone', '0201112222')->first());
    }

    public function test_codes_cannot_be_resent_too_quickly_or_too_often(): void
    {
        $this->post(route('refer.register'), ['name' => 'Kofi', 'phone' => '0201112222', 'password' => 'bubbles1', 'password_confirmation' => 'bubbles1']);
        $this->post(route('refer.resend'))->assertSessionHasErrors('code'); // wait a minute first

        $this->travel(61)->seconds();
        $this->post(route('refer.resend'))->assertRedirect(route('refer', ['mode' => 'verify']));
        $this->assertSame(2, \App\Models\SmsMessage::where('label', \App\Support\TextTango::OTP_LABEL)->count());

        $this->travel(61)->seconds();
        $this->post(route('refer.resend'));
        $this->travel(61)->seconds();
        $this->post(route('refer.resend'))->assertSessionHasErrors('phone'); // 3 per 15 minutes
        $this->assertSame(3, \App\Models\SmsMessage::where('label', \App\Support\TextTango::OTP_LABEL)->count());
    }

    public function test_a_forgotten_password_is_reset_with_an_sms_code(): void
    {
        $referrer = $this->referrer();
        $referrer->update(['password' => 'bubbles1']);
        $this->post(route('refer.login'), ['phone' => '0201112222', 'password' => 'bubbles1']);
        $otherDevice = session()->all();
        $this->flushSession();

        $this->post(route('refer.forgot'), ['phone' => '0559998888'])->assertSessionHasErrors('phone'); // no account
        $this->post(route('refer.forgot'), ['phone' => '020 111 2222'])->assertRedirect(route('refer', ['mode' => 'verify']));
        $this->get(route('refer', ['mode' => 'verify']))->assertOk()->assertSee('Reset your password');

        $this->post(route('refer.verify'), ['code' => $this->lastCode(), 'password' => 'newbubbles', 'password_confirmation' => 'newbubbles'])
            ->assertRedirect(route('earn'));
        $this->assertTrue(Hash::check('newbubbles', $referrer->fresh()->password));
        $this->get(route('earn'))->assertOk();

        $this->flushSession();
        $this->withSession($otherDevice)->get(route('earn'))->assertRedirect(route('refer')); // old sessions are out
    }

    public function test_an_existing_account_cannot_be_registered_again(): void
    {
        $this->referrer()->update(['password' => 'bubbles1']);

        $this->post(route('refer.register'), ['name' => 'Someone', 'phone' => '0201112222', 'password' => 'takeover', 'password_confirmation' => 'takeover'])
            ->assertSessionHasErrors('phone');
        $this->assertTrue(Hash::check('bubbles1', Referrer::where('phone', '0201112222')->value('password')));
        $this->assertNull(session('referrer_id'));
    }

    public function test_customers_sign_in_with_phone_and_password(): void
    {
        $referrer = $this->referrer();
        $referrer->update(['password' => 'bubbles1']);

        $this->post(route('refer.login'), ['phone' => '020 111 2222', 'password' => 'wrong'])->assertSessionHasErrors('password');
        $this->assertNull(session('referrer_id'));

        $this->post(route('refer.login'), ['phone' => '+233201112222', 'password' => 'bubbles1'])->assertRedirect(route('earn'));
        $this->get(route('earn'))->assertOk()->assertSee($referrer->code);
    }

    public function test_accounts_without_a_password_are_sent_to_create_one(): void
    {
        $this->referrer(); // created automatically from the track page, no password yet

        $this->post(route('refer.login'), ['phone' => '0201112222', 'password' => 'guess'])
            ->assertRedirect(route('refer', ['mode' => 'register']));
        $this->assertNull(session('referrer_id'));
    }

    public function test_repeated_wrong_passwords_lock_the_phone(): void
    {
        $this->referrer()->update(['password' => 'bubbles1']);

        foreach (range(1, 5) as $i) {
            $this->post(route('refer.login'), ['phone' => '0201112222', 'password' => 'wrong'.$i]);
        }

        $this->post(route('refer.login'), ['phone' => '0201112222', 'password' => 'bubbles1'])->assertSessionHasErrors('phone');
        $this->assertNull(session('referrer_id'));
    }

    public function test_changing_the_password_signs_out_other_devices(): void
    {
        $referrer = $this->referrer();
        $referrer->update(['password' => 'bubbles1']);
        $this->post(route('refer.login'), ['phone' => '0201112222', 'password' => 'bubbles1']);
        $otherDevice = session()->all();

        $new = ['password' => 'newbubbles', 'password_confirmation' => 'newbubbles'];
        $this->post(route('earn.password'), ['current_password' => 'nope'] + $new)->assertSessionHasErrors('current_password');
        $this->post(route('earn.password'), ['current_password' => 'bubbles1'] + $new)->assertRedirect(route('earn'));

        $this->get(route('earn'))->assertOk();                                     // this device stays in
        $this->flushSession();
        $this->withSession($otherDevice)->get(route('earn'))->assertRedirect(route('refer')); // the old one is out
    }

    public function test_new_accounts_get_their_referral_link_by_sms(): void
    {
        $this->post(route('refer.register'), [
            'name' => 'Esi Owusu', 'phone' => '0245556666', 'password' => 'bubbles1', 'password_confirmation' => 'bubbles1',
        ]);
        $this->assertSame(0, \App\Models\SmsMessage::where('label', 'Referral welcome')->count()); // not before the code
        $this->post(route('refer.verify'), ['code' => $this->lastCode()])->assertRedirect(route('earn'));

        $referrer = Referrer::where('phone', '0245556666')->firstOrFail();
        $sms = \App\Models\SmsMessage::where('label', 'Referral welcome')->sole();
        $this->assertSame('0245556666', $sms->to);
        $this->assertStringContainsString($referrer->link(), $sms->body);
        $this->assertStringContainsString($referrer->code, $sms->body);
    }

    public function test_signed_in_customers_can_edit_their_profile_name(): void
    {
        $referrer = $this->referrer();
        $referrer->update(['password' => 'bubbles1']);

        $this->post(route('earn.profile'), ['name' => 'Hacker'])->assertRedirect(route('refer')); // guests can't

        $this->post(route('refer.login'), ['phone' => '0201112222', 'password' => 'bubbles1']);
        $this->get(route('earn'))->assertOk()->assertSee('My profile')->assertSee('Kofi');

        $this->post(route('earn.profile'), ['name' => ''])->assertSessionHasErrors('name');
        $this->post(route('earn.profile'), ['name' => '  Kofi Mensah ', 'phone' => '0559998888'])
            ->assertRedirect(route('earn').'#profile');

        $referrer->refresh();
        $this->assertSame('Kofi Mensah', $referrer->name);
        $this->assertSame('0201112222', $referrer->phone); // the sign-in number can't be changed here
        $this->get(route('earn'))->assertOk()->assertSee('Kofi Mensah');
    }

    public function test_signing_out_ends_the_session(): void
    {
        $this->referrer()->update(['password' => 'bubbles1']);
        $this->post(route('refer.login'), ['phone' => '0201112222', 'password' => 'bubbles1']);
        $this->get(route('home'))->assertSee('Sign out');

        $this->post(route('earn.logout'))->assertRedirect(route('refer'))->assertSessionHas('popped');
        $this->assertNull(session('referrer_id'));
        $this->get(route('earn'))->assertRedirect(route('refer'));
        $this->get(route('home'))->assertDontSee('Sign out');
    }

    public function test_withdrawals_are_limited_to_the_balance_and_processed_by_the_admin(): void
    {
        $ref = $this->referrer();
        Setting::put('referral.reward_type', 'fixed');
        Setting::put('referral.reward_value', '30');
        $this->checkout(['referral_code' => $ref->code]);
        $this->deliver(Order::firstOrFail());
        auth()->logout();

        $ref->update(['password' => 'bubbles1']);
        $this->post(route('refer.login'), ['phone' => $ref->phone, 'password' => 'bubbles1']);
        $momo = ['momo_number' => '0201112222', 'momo_network' => 'mtn', 'momo_name' => 'Kofi Boateng'];

        $this->post(route('earn.withdraw'), $momo + ['amount' => 50])->assertSessionHasErrors('amount');
        $this->post(route('earn.withdraw'), $momo + ['amount' => 30])->assertRedirect(route('earn'));
        $this->assertEquals(0, $ref->balance());

        $w = ReferralWithdrawal::firstOrFail();
        $this->actingAs(User::factory()->create())
            ->patch(route('dashboard.referrals.withdrawals', $w), ['status' => 'rejected', 'admin_note' => 'Wrong name']);
        $this->assertSame('rejected', $w->fresh()->status);
        $this->assertEquals(30, $ref->balance()); // back in the balance

        $this->get(route('dashboard.referrals'))->assertOk()->assertSee('Kofi Boateng');
    }

    public function test_an_admin_can_reset_a_forgotten_password(): void
    {
        $referrer = $this->referrer();
        $referrer->update(['password' => 'forgotten1']);
        $this->post(route('refer.login'), ['phone' => '0201112222', 'password' => 'forgotten1']);
        $customerDevice = session()->all();
        $this->flushSession();

        $admin = User::factory()->create();
        $this->actingAs($admin)->get(route('dashboard.referrals', ['q' => '+233 20 111 2222']))
            ->assertOk()->assertSee('Kofi Boateng')->assertSee('Reset password');

        $this->post(route('dashboard.referrals.password', $referrer))->assertSessionHas('status');
        $sms = \App\Models\SmsMessage::where('label', 'Password reset')->firstOrFail();
        $this->assertSame('0201112222', $sms->to);
        preg_match('/the password (\w+)/', $sms->body, $m);
        $this->assertStringContainsString($m[1], session('status'));
        $this->assertFalse(Hash::check('forgotten1', $referrer->fresh()->password));

        auth()->logout();
        $this->flushSession();
        $this->withSession($customerDevice)->get(route('earn'))->assertRedirect(route('refer')); // old sessions are out
        $this->post(route('refer.login'), ['phone' => '0201112222', 'password' => $m[1]])->assertRedirect(route('earn'));
    }

    public function test_guests_cannot_reset_passwords(): void
    {
        $referrer = $this->referrer();
        $referrer->update(['password' => 'bubbles1']);

        $this->post(route('dashboard.referrals.password', $referrer))->assertRedirect();
        $this->assertTrue(Hash::check('bubbles1', $referrer->fresh()->password));
    }

    public function test_the_programme_can_be_switched_off(): void
    {
        Setting::put('referral.enabled', '0');

        $this->get(route('refer'))->assertNotFound();
        $this->checkout(['referral_code' => 'ANYTHING'])->assertSessionHasNoErrors();
        $this->assertEquals(0, Order::firstOrFail()->discount);
    }
}
