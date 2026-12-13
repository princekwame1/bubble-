<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Paystack Mobile Money checkout (https://paystack.com/docs/api/transaction).
 *
 * 1. initialize(): create a transaction limited to the mobile_money channel and get
 *    the Paystack-hosted payment page URL.
 * 2. verify(): ask Paystack for the transaction's real status. An order is only marked
 *    paid from a verified response, never from query-string values.
 */
class Paystack
{
    private const BASE = 'https://api.paystack.co';

    public static function enabled(): bool
    {
        return (bool) config('services.paystack.secret_key');
    }

    /** Amount in pesewas, as Paystack expects for GHS. */
    public static function pesewas(Order $order): int
    {
        return (int) round((float) $order->total * 100);
    }

    /** Returns the Paystack payment page URL, or null if it couldn't be created. */
    public static function initialize(Order $order): ?string
    {
        if (! self::enabled()) {
            return null;
        }

        $reference = $order->code.'-'.Str::upper(Str::random(6));

        try {
            $response = self::client()->post(self::BASE.'/transaction/initialize', [
                'email' => $order->email ?: self::placeholderEmail($order),
                'amount' => self::pesewas($order),
                'currency' => 'GHS',
                'reference' => $reference,
                'channels' => ['mobile_money'],
                'callback_url' => route('payment.callback'),
                'metadata' => [
                    'order_code' => $order->code,
                    'cancel_action' => route('track', $order),
                    'custom_fields' => [
                        ['display_name' => 'Order', 'variable_name' => 'order_code', 'value' => $order->code],
                        ['display_name' => 'Customer', 'variable_name' => 'customer', 'value' => $order->customer_name],
                    ],
                ],
            ]);

            if ($response->successful() && $response->json('status') && $url = $response->json('data.authorization_url')) {
                $order->update(['payment_reference' => $reference]);

                return $url;
            }

            Log::error('Paystack: initialize failed', ['order' => $order->code, 'status' => $response->status(), 'body' => $response->json()]);
        } catch (Throwable $e) {
            Log::error('Paystack: initialize error', ['order' => $order->code, 'error' => $e->getMessage()]);
        }

        return null;
    }

    /** The verified transaction data from Paystack, or null. */
    public static function verify(string $reference): ?array
    {
        if (! self::enabled()) {
            return null;
        }

        try {
            $response = self::client()->get(self::BASE.'/transaction/verify/'.rawurlencode($reference));

            if ($response->successful() && $response->json('status')) {
                return $response->json('data');
            }

            Log::warning('Paystack: verify failed', ['reference' => $reference, 'status' => $response->status(), 'body' => $response->json()]);
        } catch (Throwable $e) {
            Log::error('Paystack: verify error', ['reference' => $reference, 'error' => $e->getMessage()]);
        }

        return null;
    }

    /** Webhooks are signed with HMAC-SHA512 of the raw body using the secret key. */
    public static function validSignature(string $payload, ?string $signature): bool
    {
        $secret = config('services.paystack.secret_key');

        return $secret && $signature && hash_equals(hash_hmac('sha512', $payload, $secret), $signature);
    }

    /**
     * Mark the order paid if Paystack's verified data matches it exactly.
     * Safe to call more than once (callback and webhook can both arrive).
     */
    public static function settle(array $tx): ?Order
    {
        $reference = (string) ($tx['reference'] ?? '');
        $order = Order::where('payment_reference', $reference)->first();

        // A retried payment gets a new reference; an earlier attempt can still succeed later.
        if (! $order && ($code = data_get($tx, 'metadata.order_code')) && str_starts_with($reference, $code.'-')) {
            $order = Order::where('code', $code)->first();
        }

        if (! $order) {
            Log::warning('Paystack: no order for reference', ['reference' => $tx['reference'] ?? null]);

            return null;
        }

        if ($order->payment_status === 'paid') {
            return $order;
        }

        $matches = ($tx['status'] ?? null) === 'success'
            && (int) ($tx['amount'] ?? 0) === self::pesewas($order)
            && strtoupper($tx['currency'] ?? '') === 'GHS';

        if (! $matches) {
            Log::warning('Paystack: transaction did not settle order', ['order' => $order->code, 'tx_status' => $tx['status'] ?? null, 'amount' => $tx['amount'] ?? null]);

            return $order;
        }

        $order->update([
            'payment_reference' => $reference,
            'payment_status' => 'paid',
            'paid_at' => now(),
            'status' => $order->status === 'pending' ? 'confirmed' : $order->status,
        ]);

        OrderSms::paid($order);

        return $order;
    }

    private static function client()
    {
        return Http::withToken(config('services.paystack.secret_key'))->acceptJson()->asJson()->timeout(20);
    }

    /** Paystack requires an email; checkout makes it optional, so derive a stable one from the phone. */
    private static function placeholderEmail(Order $order): string
    {
        return preg_replace('/\D+/', '', $order->phone).'@'.config('services.paystack.email_domain');
    }
}
