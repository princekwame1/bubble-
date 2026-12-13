<?php

namespace App\Http\Controllers;

use App\Models\ReferralWithdrawal;
use App\Models\Referrer;
use App\Support\OrderSms;
use App\Support\Referrals;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;

/**
 * The customer side of refer-to-earn. Customers create an account with their name, phone
 * and a password, proving the phone with a code sent by SMS, then sign in with their phone
 * and password. A forgotten password is reset the same way, with an SMS code.
 */
class ReferralController extends Controller
{
    private const PHONE_RULE = ['required', 'regex:/^(\+?233|0)[235]\d{8}$/'];

    private const OTP_LENGTH = 6;

    private const OTP_TTL = 600; // seconds a code stays valid

    private const OTP_MAX_ATTEMPTS = 5;

    private const OTP_RESEND_AFTER = 60; // seconds before "send a new code" works

    private const PHONE_MSG = ['phone.regex' => 'Enter a valid Ghana number, e.g. 024 123 4567.'];

    public function show()
    {
        abort_unless(Referrals::enabled(), 404);

        if ($this->referrer()) {
            return redirect()->route('earn');
        }

        $mode = in_array(request('mode'), ['register', 'verify', 'forgot'], true) ? request('mode') : 'login';
        if ($mode === 'verify' && ! $this->pendingOtp()) {
            $mode = 'login';
        }

        return view('shop.refer', [
            'reward' => Referrals::describe('reward'),
            'discount' => Referrals::describe('discount'),
            'mode' => $mode,
            'pending' => $mode === 'verify' ? array_intersect_key($this->pendingOtp(), array_flip(['purpose', 'phone'])) : null,
        ]);
    }

    /** Everyday sign-in: phone + password. */
    public function login(Request $request)
    {
        abort_unless(Referrals::enabled(), 404);

        $request->merge(['phone' => preg_replace('/[\s\-()]+/', '', (string) $request->input('phone'))]);
        $data = $request->validate(['phone' => self::PHONE_RULE, 'password' => 'required|string'], self::PHONE_MSG);
        $phone = Referrer::normalisePhone($data['phone']);

        // Five wrong guesses per phone locks it for 15 minutes, on top of the per-IP route throttle.
        $key = 'refer-login:'.$phone;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            return back()->withInput($request->only('phone'))->withErrors(['phone' => "Too many attempts. Try again in {$minutes} minute(s) or reset your password."]);
        }

        $referrer = Referrer::where('phone', $phone)->first();

        if (! $referrer?->password) {
            return redirect()->route('refer', ['mode' => 'register'])->withInput($request->only('phone'))
                ->with('popped', "You haven't set a password yet. Create one to open your earnings.");
        }

        if (! Hash::check($data['password'], $referrer->password)) {
            RateLimiter::hit($key, 900);

            return back()->withInput($request->only('phone'))->withErrors(['password' => 'Wrong phone number or password.']);
        }

        RateLimiter::clear($key);
        $this->signIn($request, $referrer);

        return redirect()->route('earn');
    }

    /** Create an account: name, phone and a password. */
    public function register(Request $request)
    {
        abort_unless(Referrals::enabled(), 404);

        $request->merge(['phone' => preg_replace('/[\s\-()]+/', '', (string) $request->input('phone'))]);
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => self::PHONE_RULE,
            'password' => ['required', 'confirmed', Password::min(6)],
        ], self::PHONE_MSG + ['name.required' => 'Tell us your name so friends know who sent them.']);
        $phone = Referrer::normalisePhone($data['phone']);

        $referrer = Referrer::where('phone', $phone)->first();

        if ($referrer?->password) {
            return redirect()->route('refer')->withInput($request->only('phone'))
                ->withErrors(['phone' => 'This number already has an account. Sign in with your password.']);
        }

        // Nothing is saved until the phone is proven with an SMS code (see verify()).
        return $this->sendCode($request, 'register', $phone, [
            'name' => trim($data['name']),
            'password' => Hash::make($data['password']),
        ]);
    }

    /** Forgot password: text a code to the number, then set a new password with it. */
    public function forgot(Request $request)
    {
        abort_unless(Referrals::enabled(), 404);

        $request->merge(['phone' => preg_replace('/[\s\-()]+/', '', (string) $request->input('phone'))]);
        $data = $request->validate(['phone' => self::PHONE_RULE], self::PHONE_MSG);
        $phone = Referrer::normalisePhone($data['phone']);

        if (! Referrer::where('phone', $phone)->exists()) {
            return back()->withInput()->withErrors(['phone' => 'We have no account for this number. Create one instead.']);
        }

        return $this->sendCode($request, 'reset', $phone);
    }

    /** Check the SMS code, then finish the sign-up or password reset it was sent for. */
    public function verify(Request $request)
    {
        abort_unless(Referrals::enabled(), 404);

        if (! $pending = $this->pendingOtp()) {
            return redirect()->route('refer')->withErrors(['phone' => 'That code has expired. Please start again.']);
        }

        $rules = ['code' => 'required|digits:'.self::OTP_LENGTH];
        if ($pending['purpose'] === 'reset') {
            $rules['password'] = ['required', 'confirmed', Password::min(6)];
        }
        $data = $request->validate($rules, ['code.digits' => 'Enter the '.self::OTP_LENGTH.'-digit code we texted you.']);

        if (! Hash::check($data['code'], $pending['code'])) {
            $pending['attempts']++;
            if ($pending['attempts'] >= self::OTP_MAX_ATTEMPTS) {
                session()->forget('refer_otp');

                return redirect()->route('refer', ['mode' => $pending['purpose'] === 'reset' ? 'forgot' : 'register'])
                    ->withErrors(['phone' => 'Too many wrong codes. Please request a new one.']);
            }
            session(['refer_otp' => $pending]);

            return back()->withErrors(['code' => "That code isn't right. Check the SMS and try again."]);
        }

        session()->forget('refer_otp');
        $phone = $pending['phone'];
        RateLimiter::clear('refer-login:'.$phone);

        if ($pending['purpose'] === 'reset') {
            $referrer = Referrer::where('phone', $phone)->firstOrFail();
            $referrer->update(['password' => $data['password']]); // signs out every other device
            $this->signIn($request, $referrer->fresh());

            return redirect()->route('earn')->with('popped', 'Password changed. You are signed in.');
        }

        $referrer = Referrer::where('phone', $phone)->first();
        if ($referrer?->password) { // someone finished signing up with this number in the meantime
            return redirect()->route('refer')->withErrors(['phone' => 'This number already has an account. Sign in with your password.']);
        }

        // A customer who ordered already has a referrer row (made from the track page) without a password.
        $referrer ??= Referrer::forCustomer($pending['name'], $phone);
        $referrer->update(['password' => $pending['password']]); // already hashed; the cast keeps it as is

        OrderSms::referralWelcome($referrer);
        $this->signIn($request, $referrer->fresh());

        return redirect()->route('earn')->with('popped', 'Account created! We\'ve sent your referral link to your phone by SMS.');
    }

    public function resend(Request $request)
    {
        abort_unless(Referrals::enabled(), 404);

        if (! $pending = $this->pendingOtp()) {
            return redirect()->route('refer');
        }

        if (($wait = $pending['sent_at'] + self::OTP_RESEND_AFTER - now()->timestamp) > 0) {
            return back()->withErrors(['code' => "Please wait {$wait} seconds before asking for a new code."]);
        }

        return $this->sendCode($request, $pending['purpose'], $pending['phone'], array_intersect_key($pending, array_flip(['name', 'password'])));
    }

    public function updateProfile(Request $request)
    {
        if (! $referrer = $this->referrer()) {
            return redirect()->route('refer');
        }

        $data = $request->validate(['name' => 'required|string|max:120'], ['name.required' => 'Tell us your name so friends know who sent them.']);

        $referrer->update(['name' => trim($data['name'])]);

        return redirect()->to(route('earn').'#profile')->with('popped', 'Profile saved.');
    }

    public function changePassword(Request $request)
    {
        if (! $referrer = $this->referrer()) {
            return redirect()->route('refer');
        }

        $data = $request->validate([
            'current_password' => 'required|string',
            'password' => ['required', 'confirmed', Password::min(6)],
        ]);

        if (! $referrer->password || ! Hash::check($data['current_password'], $referrer->password)) {
            return back()->withErrors(['current_password' => "That isn't your current password."]);
        }

        $referrer->update(['password' => $data['password']]);
        $this->signIn($request, $referrer->fresh()); // keep this device signed in; others are signed out

        return redirect()->route('earn')->with('popped', 'Password changed.');
    }

    public function dashboard()
    {
        if (! $referrer = $this->referrer()) {
            return redirect()->route('refer');
        }

        return view('shop.earn', [
            'referrer' => $referrer,
            'balance' => $referrer->balance(),
            'earned' => $referrer->earned(),
            'pending' => $referrer->pendingRewards(),
            'withdrawn' => (float) $referrer->withdrawals()->where('status', 'paid')->sum('amount'),
            'orders' => $referrer->orders()->whereNotNull('referral_status')->latest()->take(50)->get(),
            'withdrawals' => $referrer->withdrawals()->latest()->get(),
            'reward' => Referrals::describe('reward'),
            'discount' => Referrals::describe('discount'),
            'minWithdrawal' => Referrals::minWithdrawal(),
        ]);
    }

    public function withdraw(Request $request)
    {
        if (! $referrer = $this->referrer()) {
            return redirect()->route('refer');
        }

        $request->merge(['momo_number' => preg_replace('/[\s\-()]+/', '', (string) $request->input('momo_number'))]);
        $data = $request->validate([
            'amount' => 'required|numeric|min:'.Referrals::minWithdrawal(),
            'momo_number' => ['required', 'regex:/^(\+?233|0)[235]\d{8}$/'],
            'momo_network' => 'required|in:'.implode(',', array_keys(ReferralWithdrawal::NETWORKS)),
            'momo_name' => 'required|string|max:120',
        ], [
            'momo_number.regex' => 'Enter a valid Mobile Money number, e.g. 024 123 4567.',
            'amount.min' => 'The minimum withdrawal is '.cedi(Referrals::minWithdrawal()).'.',
        ]);

        $withdrawal = DB::transaction(function () use ($referrer, $data) {
            // Lock the referrer so two quick requests can't both spend the same balance.
            $referrer = Referrer::whereKey($referrer->id)->lockForUpdate()->first();
            if ((float) $data['amount'] > $referrer->balance()) {
                return null;
            }

            return $referrer->withdrawals()->create([
                'amount' => round((float) $data['amount'], 2),
                'momo_number' => Referrer::normalisePhone($data['momo_number']),
                'momo_network' => $data['momo_network'],
                'momo_name' => trim($data['momo_name']),
            ]);
        });

        if (! $withdrawal) {
            return back()->withInput()->withErrors(['amount' => 'That is more than your available balance.']);
        }

        OrderSms::withdrawalRequested($withdrawal);

        return redirect()->route('earn')->with('popped', 'Withdrawal requested! We\'ll send '.cedi($withdrawal->amount).' to your Mobile Money soon.');
    }

    public function logout(Request $request)
    {
        session()->forget(['referrer_id', 'referrer_pw']);
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return redirect()->route('refer')->with('popped', 'You have signed out.');
    }

    private function signIn(Request $request, Referrer $referrer): void
    {
        $request->session()->regenerate();
        // Remember which password this session was opened with, so changing it signs out other devices.
        session(['referrer_id' => $referrer->id, 'referrer_pw' => hash('sha256', (string) $referrer->password)]);
    }

    /** Text a fresh one-time code and remember (hashed) what it unlocks in this session. */
    private function sendCode(Request $request, string $purpose, string $phone, array $extra = [])
    {
        // At most 3 codes per number every 15 minutes, so the page can't be used to spam someone.
        $key = 'refer-otp:'.$phone;
        if (RateLimiter::tooManyAttempts($key, 3)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['phone' => "Too many codes sent to this number. Try again in {$minutes} minute(s)."]);
        }
        RateLimiter::hit($key, 900);

        $code = str_pad((string) random_int(0, 10 ** self::OTP_LENGTH - 1), self::OTP_LENGTH, '0', STR_PAD_LEFT);

        session(['refer_otp' => [
            'purpose' => $purpose,
            'phone' => $phone,
            'code' => Hash::make($code),
            'attempts' => 0,
            'sent_at' => now()->timestamp,
            'expires_at' => now()->timestamp + self::OTP_TTL,
        ] + $extra]);

        OrderSms::referralCode($phone, $code, intdiv(self::OTP_TTL, 60));

        return redirect()->route('refer', ['mode' => 'verify'])
            ->with('popped', 'We texted a '.self::OTP_LENGTH.'-digit code to '.$phone.'.');
    }

    /** @return array{purpose: string, phone: string, code: string, attempts: int, sent_at: int, expires_at: int}|null */
    private function pendingOtp(): ?array
    {
        $pending = session('refer_otp');

        if (! is_array($pending) || ($pending['expires_at'] ?? 0) < now()->timestamp) {
            session()->forget('refer_otp');

            return null;
        }

        return $pending;
    }

    private function referrer(): ?Referrer
    {
        return Referrer::current();
    }
}
