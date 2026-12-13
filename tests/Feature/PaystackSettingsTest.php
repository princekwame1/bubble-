<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaystackSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_see_settings(): void
    {
        $this->get('/dashboard/settings')->assertRedirect('/login');
    }

    public function test_admin_saves_keys_encrypted_and_they_override_config(): void
    {
        Http::fake(['api.paystack.co/*' => Http::response(['status' => true, 'data' => []])]);
        $admin = User::factory()->create();

        $this->actingAs($admin)->get('/dashboard/settings')->assertOk()->assertSee('not configured');

        $this->actingAs($admin)->put('/dashboard/settings', [
            'secret_key' => 'sk_test_abc123',
            'public_key' => 'pk_test_xyz789',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertStringNotContainsString('sk_test_abc123', DB::table('settings')->where('key', 'paystack.secret_key')->value('value'));
        $this->assertSame('sk_test_abc123', Setting::get('paystack.secret_key'));

        Setting::applyToConfig();
        $this->assertSame('sk_test_abc123', config('services.paystack.secret_key'));

        $page = $this->actingAs($admin)->get('/dashboard/settings')->assertSee('Test mode');
        $page->assertDontSee('sk_test_abc123');

        // Leaving the secret empty keeps the saved one.
        $this->actingAs($admin)->put('/dashboard/settings', ['public_key' => 'pk_test_new1'])->assertSessionHasNoErrors();
        $this->assertSame('sk_test_abc123', Setting::get('paystack.secret_key'));
    }

    public function test_rejected_or_malformed_keys_are_not_saved(): void
    {
        Http::fake(['api.paystack.co/*' => Http::response(['status' => false, 'message' => 'Invalid key'], 401)]);
        $admin = User::factory()->create();

        $this->actingAs($admin)->put('/dashboard/settings', ['secret_key' => 'sk_live_bad'])->assertSessionHasErrors('secret_key');
        $this->actingAs($admin)->put('/dashboard/settings', ['secret_key' => 'nonsense'])->assertSessionHasErrors('secret_key');
        $this->actingAs($admin)->put('/dashboard/settings', ['secret_key' => 'sk_live_a1', 'public_key' => 'pk_test_b2'])->assertSessionHasErrors('public_key');

        $this->assertNull(Setting::get('paystack.secret_key'));
    }
}
