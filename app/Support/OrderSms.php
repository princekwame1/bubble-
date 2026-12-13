<?php

namespace App\Support;

use App\Models\Order;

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

        self::later(function () use ($order, $customer, $shop) {
            TextTango::send($order->phone, $customer, 'Order placed');

            if ($admin = config('services.texttango.admin_phone')) {
                TextTango::send(array_map('trim', explode(',', $admin)), $shop, 'New order alert');
            }
        });
    }

    /** Customer receipt once Paystack confirms the Mobile Money payment. */
    public static function paid(Order $order): void
    {
        $total = 'GHS '.number_format((float) $order->total, 2);
        $message = "Payment received! {$total} for BubblePop order {$order->code} is paid and your order is confirmed. Track: ".route('track', $order);

        self::later(fn () => TextTango::send($order->phone, $message, 'Payment received'));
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

        self::later(fn () => TextTango::send($order->phone, $message, 'Order '.$order->status_label));
    }

    private static function later(callable $send): void
    {
        // Runs once the page has been sent to the browser, so customers never wait on the SMS provider.
        \Illuminate\Support\defer($send);
    }
}
