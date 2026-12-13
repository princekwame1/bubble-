<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Support\Paystack;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    /** Start (or retry) the Paystack Mobile Money payment for an order. */
    public function pay(Order $order)
    {
        if (! $order->needsOnlinePayment()) {
            return redirect()->route('track', $order);
        }

        if ($url = Paystack::initialize($order)) {
            return redirect()->away($url);
        }

        return redirect()->route('track', $order)
            ->with('pay_error', "We couldn't open the Mobile Money payment page just now. Please try again in a moment.");
    }

    /** Paystack sends the customer back here after they pay. */
    public function callback(Request $request)
    {
        $reference = (string) $request->query('reference', $request->query('trxref', ''));
        $order = Order::where('payment_reference', $reference)->first();

        if (! $reference || ! $order) {
            return redirect()->route('home')->with('popped', "We couldn't find that payment.");
        }

        if ($tx = Paystack::verify($reference)) {
            $order = Paystack::settle($tx) ?? $order;
        }

        return $order->payment_status === 'paid'
            ? redirect()->route('track', $order)->with('paid', true)
            : redirect()->route('track', $order)->with('pay_error', 'Your payment was not completed. You can try again below.');
    }

    /** Server-to-server confirmation from Paystack (covers customers who close the page). */
    public function webhook(Request $request)
    {
        $payload = $request->getContent();

        if (! Paystack::validSignature($payload, $request->header('x-paystack-signature'))) {
            Log::warning('Paystack: webhook with bad signature', ['ip' => $request->ip()]);

            return response('Invalid signature', 401);
        }

        $event = json_decode($payload, true) ?: [];

        if (($event['event'] ?? null) === 'charge.success' && $reference = data_get($event, 'data.reference')) {
            // Re-check with Paystack rather than trusting the webhook body alone.
            if ($tx = Paystack::verify($reference)) {
                Paystack::settle($tx);
            }
        }

        return response('OK', 200);
    }
}
