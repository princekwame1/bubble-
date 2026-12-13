<?php

namespace App\Support;

use App\Models\Order;
use App\Models\Referrer;
use App\Models\Setting;

/**
 * Refer-to-earn: a friend who orders through a customer's link gets a discount on their
 * first order, and the customer earns a reward once that order is delivered.
 * Both are set from the dashboard as a percentage of the subtotal or a fixed GH₵ amount.
 */
class Referrals
{
    public const TYPES = ['percent' => 'Percentage of order subtotal', 'fixed' => 'Fixed amount (GH₵)'];

    public const DEFAULTS = [
        'referral.enabled' => '1',
        'referral.reward_type' => 'fixed',
        'referral.reward_value' => '5',
        'referral.discount_type' => 'percent',
        'referral.discount_value' => '0',
        'referral.min_withdrawal' => '20',
    ];

    public static function enabled(): bool
    {
        return self::setting('referral.enabled') === '1';
    }

    /** Whether a referred friend gets anything off; off by default, the dashboard can switch it on. */
    public static function hasDiscount(): bool
    {
        return self::rule('discount')['value'] > 0;
    }

    public static function minWithdrawal(): float
    {
        return (float) self::setting('referral.min_withdrawal');
    }

    /** @return array{type: string, value: float} for 'reward' (referrer) or 'discount' (friend). */
    public static function rule(string $which): array
    {
        return [
            'type' => self::setting("referral.{$which}_type"),
            'value' => (float) self::setting("referral.{$which}_value"),
        ];
    }

    public static function amount(string $which, float $subtotal): float
    {
        $rule = self::rule($which);
        $amount = $rule['type'] === 'percent' ? $subtotal * min($rule['value'], 100) / 100 : $rule['value'];

        return round(max(0, min($amount, $subtotal)), 2);
    }

    /** "5%" or "GH₵ 10.00", for display. */
    public static function describe(string $which): string
    {
        $rule = self::rule($which);

        return $rule['type'] === 'percent' ? rtrim(rtrim(number_format($rule['value'], 2), '0'), '.').'%' : cedi($rule['value']);
    }

    public static function find(?string $code): ?Referrer
    {
        $code = strtoupper(trim((string) $code));

        return $code === '' ? null : Referrer::where('code', $code)->first();
    }

    /** Referral discounts are for a new customer's first order, and never for your own link. */
    public static function eligible(Referrer $referrer, string $phone): bool
    {
        $phone = Referrer::normalisePhone($phone);

        return $referrer->phone !== $phone
            && ! Order::where('phone', 'like', '%'.substr($phone, -9))->where('status', '!=', 'cancelled')->exists();
    }

    /** Called whenever an order's status changes: delivered earns the reward, cancelled voids it. */
    public static function sync(Order $order): void
    {
        if (! $order->referrer_id) {
            return;
        }

        if ($order->status === 'delivered' && $order->referral_status === 'pending') {
            $order->update(['referral_status' => 'earned']);
            OrderSms::referralEarned($order);
        } elseif ($order->status === 'cancelled' && in_array($order->referral_status, ['pending', 'earned'], true)) {
            $order->update(['referral_status' => 'void']);
        }
    }

    private static function setting(string $key): string
    {
        return (string) Setting::get($key, self::DEFAULTS[$key]);
    }
}
