<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Throwable;

class SettingsController extends Controller
{
    public function edit()
    {
        $secret = (string) config('services.paystack.secret_key');

        return view('admin.settings', [
            'publicKey' => config('services.paystack.public_key'),
            'secretHint' => $secret ? substr($secret, 0, 8).str_repeat('•', 8).substr($secret, -4) : null,
            'secretFromDb' => (bool) Setting::get('paystack.secret_key'),
            'mode' => str_starts_with($secret, 'sk_live_') ? 'Live' : (str_starts_with($secret, 'sk_test_') ? 'Test' : null),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'secret_key' => ['nullable', 'string', 'max:200', 'regex:/^sk_(test|live)_[A-Za-z0-9]+$/'],
            'public_key' => ['nullable', 'string', 'max:200', 'regex:/^pk_(test|live)_[A-Za-z0-9]+$/'],
        ], [
            'secret_key.regex' => 'The secret key should start with sk_test_ or sk_live_.',
            'public_key.regex' => 'The public key should start with pk_test_ or pk_live_.',
        ]);

        $secret = $data['secret_key'] ?? null;
        $public = $data['public_key'] ?? null;

        if ($secret && $public && substr($secret, 3, 4) !== substr($public, 3, 4)) {
            return back()->withInput()->withErrors(['public_key' => 'Secret and public keys must both be test keys or both be live keys.']);
        }

        // Check a new secret key with Paystack before saving it.
        if ($secret && ! $this->keyWorks($secret)) {
            return back()->withInput()->withErrors(['secret_key' => 'Paystack rejected that secret key. Please copy it again from your Paystack dashboard.']);
        }

        if ($secret) {
            Setting::put('paystack.secret_key', $secret);
        }
        Setting::put('paystack.public_key', $public);

        return back()->with('status', 'Paystack settings saved.');
    }

    /** Remove the saved secret key so the .env value (if any) is used again. */
    public function clearSecret()
    {
        Setting::put('paystack.secret_key', null);

        return back()->with('status', 'Saved Paystack secret key removed.');
    }

    private function keyWorks(string $secret): bool
    {
        try {
            $response = Http::withToken($secret)->acceptJson()->timeout(15)
                ->get('https://api.paystack.co/transaction', ['perPage' => 1]);

            return $response->status() !== 401;
        } catch (Throwable) {
            return true; // Network trouble: don't block saving.
        }
    }
}
