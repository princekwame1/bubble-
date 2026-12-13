<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ReferralWithdrawal;
use App\Models\Referrer;
use App\Models\Setting;
use App\Support\OrderSms;
use App\Support\Referrals;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class ReferralController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q'));

        return view('admin.referrals', [
            'search' => $search,
            'settings' => [
                'enabled' => Referrals::enabled(),
                'reward' => Referrals::rule('reward'),
                'discount' => Referrals::rule('discount'),
                'min_withdrawal' => Referrals::minWithdrawal(),
            ],
            'withdrawals' => ReferralWithdrawal::with('referrer')
                ->orderByRaw("status = 'pending' desc")->latest()->paginate(20),
            'referrers' => Referrer::query()
                ->withCount(['orders as referred_count' => fn ($q) => $q->whereNotNull('referral_status')])
                ->withSum(['orders as earned_sum' => fn ($q) => $q->where('referral_status', 'earned')], 'referral_reward')
                ->withSum(['withdrawals as paid_sum' => fn ($q) => $q->where('status', 'paid')], 'amount')
                ->when($search === '', fn ($q) => $q->whereHas('orders', fn ($q) => $q->whereNotNull('referral_status')))
                ->when($search !== '', function ($q) use ($search) {
                    $phone = Referrer::normalisePhone($search);
                    $q->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                        ->orWhere('code', strtoupper($search))
                        ->when(strlen($phone) === 10, fn ($q) => $q->orWhere('phone', $phone)));
                })
                ->orderByDesc('earned_sum')->take(50)->get(),
            'totals' => [
                'pending' => (float) ReferralWithdrawal::where('status', 'pending')->sum('amount'),
                'paid' => (float) ReferralWithdrawal::where('status', 'paid')->sum('amount'),
                'orders' => Order::whereNotNull('referral_status')->where('referral_status', '!=', 'void')->count(),
            ],
            'types' => Referrals::TYPES,
        ]);
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'enabled' => 'nullable|boolean',
            'reward_type' => 'required|in:'.implode(',', array_keys(Referrals::TYPES)),
            'reward_value' => 'required|numeric|min:0|max:100000',
            'discount_type' => 'required|in:'.implode(',', array_keys(Referrals::TYPES)),
            'discount_value' => 'required|numeric|min:0|max:100000',
            'min_withdrawal' => 'required|numeric|min:1|max:100000',
        ]);

        foreach (['reward', 'discount'] as $which) {
            if ($data["{$which}_type"] === 'percent' && $data["{$which}_value"] > 100) {
                return back()->withInput()->withErrors(["{$which}_value" => 'A percentage can be at most 100.']);
            }
        }

        Setting::put('referral.enabled', $request->boolean('enabled') ? '1' : '0');
        foreach (['reward_type', 'reward_value', 'discount_type', 'discount_value', 'min_withdrawal'] as $key) {
            Setting::put("referral.{$key}", (string) $data[$key]);
        }

        return back()->with('status', 'Refer & Earn settings saved.');
    }

    public function processWithdrawal(Request $request, ReferralWithdrawal $withdrawal)
    {
        $data = $request->validate([
            'status' => 'required|in:paid,rejected',
            'admin_note' => 'nullable|string|max:255',
        ]);

        if ($withdrawal->status !== 'pending') {
            return back()->withErrors(['status' => 'That withdrawal has already been processed.']);
        }

        $withdrawal->update($data + ['processed_at' => now()]);
        OrderSms::withdrawalProcessed($withdrawal);

        return back()->with('status', 'Withdrawal of '.cedi($withdrawal->amount).' marked as '.strtolower(ReferralWithdrawal::STATUSES[$data['status']]).'.');
    }

    /**
     * Give a referrer who forgot their password a temporary one. It is texted to the phone on the
     * account (so only the number's owner gets it) and shown here once, to read out if they call.
     * Changing the password signs the account out everywhere.
     */
    public function resetPassword(Referrer $referrer)
    {
        $password = strtolower(Str::password(8, symbols: false));
        $password = preg_replace_callback('/[01lo]/', fn () => (string) random_int(2, 9), $password); // easy to read out

        $referrer->update(['password' => $password]);
        RateLimiter::clear('refer-login:'.$referrer->phone);
        OrderSms::passwordReset($referrer, $password);

        return back()->with('status', "New password for {$referrer->name} ({$referrer->phone}): {$password} — we've texted it to them. They can change it from their earnings page.");
    }
}
