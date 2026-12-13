<?php

namespace App\Support;

use App\Models\Order;
use App\Models\ReferralWithdrawal;
use App\Models\Referrer;
use App\Models\SmsMessage;

/**
 * The SMS messages BubblePop sends about an order.
 * Sent after the HTTP response so customers never wait on the SMS provider.
 */
class OrderSms
{
    /** Customer + shop alert when an order is placed. */
    public static function placed(Order $order): void
    {
        $first = strtok(trim($order->customer_name), ' ') ?: 'there';
        $total = 'GHS '.number_format((float) $order->total, 2);
        $pay = $order->payment_method === 'momo' ? 'Complete your Mobile Money payment to confirm it' : 'Pay cash on delivery';

        $customer = "Hi {$first}, thanks for your BubblePop order {$order->code}! Total {$total}. {$pay}. "
            ."Track it: ".route('track', $order);

        $shop = "New order {$order->code}: {$total}, {$order->customer_name} ({$order->phone}), {$order->zone_name}.";

        self::queue($order->phone, $customer, 'Order placed', $order);

        if ($admin = config('services.texttango.admin_phone')) {
            self::queue(array_map('trim', explode(',', $admin)), $shop, 'New order alert', $order);
        }
    }

    /** Customer receipt once Paystack confirms the Mobile Money payment. */
    public static function paid(Order $order): void
    {
        $total = 'GHS '.number_format((float) $order->total, 2);
        $message = "Payment received! {$total} for BubblePop order {$order->code} is paid and your order is confirmed. Track: ".route('track', $order);

        self::queue($order->phone, $message, 'Payment received', $order);
    }

    /** Customer update when the shop changes an order's status. */
    public static function statusChanged(Order $order): void
    {
        $message = match ($order->status) {
            'confirmed' => "Good news! Your BubblePop order {$order->code} is confirmed and being packed.",
            'out_for_delivery' => "Your BubblePop order {$order->code} is on the way! Our rider will call you before arriving.",
            'delivered' => "Your BubblePop order {$order->code} has been delivered. Enjoy the bubbles!",
            'cancelled' => "Your BubblePop order {$order->code} has been cancelled. Please contact us if this is a mistake.",
            default => null,
        };

        if (! $message) {
            return;
        }

        $message .= ' Track: '.route('track', $order);

        self::queue($order->phone, $message, 'Order '.$order->status_label, $order);
    }

    /** Tell the referrer they've earned a reward from a friend's delivered order. */
    public static function referralEarned(Order $order): void
    {
        $referrer = $order->referrer;
        if (! $referrer || (float) $order->referral_reward <= 0) {
            return;
        }

        $message = 'You earned '.cedi($order->referral_reward).' because a friend ordered from BubblePop with your link! '
            .'See your balance and withdraw to Mobile Money: '.route('earn');

        self::queue($referrer->phone, $message, 'Referral reward', $order);
    }

    /** Alert the shop that a referrer wants their earnings sent to Mobile Money. */
    public static function withdrawalRequested(ReferralWithdrawal $w): void
    {
        $admin = config('services.texttango.admin_phone');
        if (! $admin) {
            return;
        }

        $message = 'Referral withdrawal request: '.cedi($w->amount)." to {$w->network_label} {$w->momo_number} ({$w->momo_name}).";

        self::queue(array_map('trim', explode(',', $admin)), $message, 'Withdrawal request');
    }

    /** Tell the referrer their withdrawal was sent (or declined). */
    public static function withdrawalProcessed(ReferralWithdrawal $w): void
    {
        $message = $w->status === 'paid'
            ? cedi($w->amount)." has been sent to your {$w->network_label} {$w->momo_number}. Thanks for sharing BubblePop!"
            : 'Your BubblePop withdrawal of '.cedi($w->amount).' was declined'.($w->admin_note ? ": {$w->admin_note}" : '.').' The amount is back in your balance.';

        self::queue($w->referrer->phone, $message, 'Withdrawal update');
    }

    /** One-time code proving the customer owns the phone (sign-up and password reset). */
    public static function referralCode(string $phone, string $code, int $minutes): void
    {
        $message = "Your BubblePop code is {$code}. It expires in {$minutes} minutes. Never share this code with anyone.";

        self::queue($phone, $message, TextTango::OTP_LABEL);
    }

    /** Welcome a new Refer & Earn account with the link to share. */
    public static function referralWelcome(Referrer $referrer): void
    {
        $message = "Welcome to BubblePop Refer & Earn, {$referrer->firstName()}! Share your link: {$referrer->link()} "
            .(Referrals::hasDiscount() ? 'Friends get '.Referrals::describe('discount').' off their first order and you' : 'You')
            .' earn '.Referrals::describe('reward')." for each friend's order once it's delivered. Your code: {$referrer->code}";

        self::queue($referrer->phone, $message, 'Referral welcome');
    }

    /** Send a referrer the temporary password an admin set for them. */
    public static function passwordReset(Referrer $referrer, string $password): void
    {
        $message = "Your BubblePop Refer & Earn password has been reset. Sign in with your phone and the password {$password}, "
            .'then change it on your earnings page: '.route('refer');

        self::queue($referrer->phone, $message, 'Password reset');
    }

    /**
     * Log the text now (so the dashboard sees it even if sending dies), then send it
     * once the page has gone to the browser, so customers never wait on the SMS provider.
     *
     * @param  string|array<int, string>  $to
     */
    private static function queue(string|array $to, string $message, string $label, ?Order $order = null): void
    {
        $sms = SmsMessage::record($to, $message, $label, $order);

        \Illuminate\Support\defer(fn () => $sms->deliver());
    }
}
