<?php

namespace App\Http\Controllers;

use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Product;
use App\Models\Referrer;
use App\Support\Cart;
use App\Support\OrderSms;
use App\Support\Paystack;
use App\Support\Referrals;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ShopController extends Controller
{
    public function home(Request $request)
    {
        $q = trim((string) $request->query('q'));

        return view('shop.home', [
            'products' => Product::where('is_active', true)
                ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                    ->where('name', 'like', "%{$q}%")
                    ->orWhere('tagline', 'like', "%{$q}%")))
                ->orderBy('id')->get(),
            'zones' => DeliveryZone::where('is_active', true)->orderBy('fee')->get(),
        ]);
    }

    public function show(Product $product)
    {
        abort_unless($product->is_active, 404);

        return view('shop.product', [
            'product' => $product,
            'more' => Product::where('is_active', true)->whereKeyNot($product->id)->take(3)->get(),
        ]);
    }

    public function cart()
    {
        return view('shop.cart', ['lines' => Cart::lines(), 'subtotal' => Cart::subtotal()]);
    }

    public function add(Request $request, Product $product)
    {
        $qty = max(1, (int) $request->input('qty', 1));
        Cart::add($product->id, $qty);

        if ($request->input('buy_now')) {
            return redirect()->route('checkout');
        }

        return back()->with('popped', $product->name.' added to your cart! 🫧');
    }

    public function update(Request $request, Product $product)
    {
        Cart::put($product->id, (int) $request->input('qty', 0));

        return redirect()->route('cart');
    }

    public function remove(Product $product)
    {
        Cart::put($product->id, 0);

        return redirect()->route('cart')->with('popped', $product->name.' removed from your cart.');
    }

    public function checkout()
    {
        $lines = Cart::lines();
        if ($lines->isEmpty()) {
            return redirect()->route('home')->with('popped', 'Your cart is empty — pick a blaster first!');
        }

        return view('shop.checkout', [
            'lines' => $lines,
            'subtotal' => Cart::subtotal(),
            'zones' => DeliveryZone::where('is_active', true)->orderBy('fee')->get(),
            'referral' => Referrals::enabled() ? [
                'code' => session('ref'),
                'rule' => Referrals::rule('discount'),
                'label' => Referrals::describe('discount'),
            ] : null,
        ]);
    }

    public function placeOrder(Request $request)
    {
        // Accept "024 123 4567" / "024-123-4567" as well as "0241234567".
        $request->merge(['phone' => preg_replace('/[\s\-()]+/', '', (string) $request->input('phone'))]);

        $data = $request->validate([
            'customer_name' => 'required|string|max:120',
            'phone' => ['required', 'regex:/^(\+?233|0)[235]\d{8}$/'],
            'email' => 'nullable|email|max:150',
            'delivery_zone_id' => 'required|exists:delivery_zones,id',
            'address' => 'required|string|max:255',
            'landmark' => 'nullable|string|max:255',
            'payment_method' => 'required|in:'.implode(',', array_keys(Order::PAYMENTS)),
            'note' => 'nullable|string|max:500',
            'referral_code' => 'nullable|string|max:20',
        ], ['phone.regex' => 'Enter a valid Ghana number, e.g. 024 123 4567.']);

        $referrer = null;
        $referralNote = null;
        if (Referrals::enabled() && filled($data['referral_code'] ?? null)) {
            $referrer = Referrals::find($data['referral_code']);
            if (! $referrer) {
                return back()->withInput()->withErrors(['referral_code' => "That referral code isn't valid. Check it or leave it empty."]);
            }
            if (! Referrals::eligible($referrer, $data['phone'])) {
                $referrer = null;
                $referralNote = 'Referral discounts are for a new customer\'s first order, so none was applied.';
            }
        }
        unset($data['referral_code']);

        $lines = Cart::lines();
        if ($lines->isEmpty()) {
            return redirect()->route('home');
        }

        foreach ($lines as $l) {
            if ($l['product']->stock < $l['qty']) {
                return back()->withInput()->withErrors(['cart' => "Only {$l['product']->stock} {$l['product']->name} left in stock."]);
            }
        }

        $zone = DeliveryZone::findOrFail($data['delivery_zone_id']);
        $subtotal = (float) $lines->sum('line');

        $discount = $referrer ? Referrals::amount('discount', $subtotal) : 0;

        $order = DB::transaction(function () use ($data, $zone, $lines, $subtotal, $discount, $referrer) {
            $order = Order::create($data + [
                'code' => 'BB-'.strtoupper(Str::random(6)),
                'phone' => preg_replace('/\s+/', '', $data['phone']),
                'zone_name' => $zone->name,
                'subtotal' => $subtotal,
                'delivery_fee' => $zone->fee,
                'discount' => $discount,
                'total' => $subtotal - $discount + (float) $zone->fee,
                'referrer_id' => $referrer?->id,
                'referral_reward' => $referrer ? Referrals::amount('reward', $subtotal) : 0,
                'referral_status' => $referrer ? 'pending' : null,
            ]);
            foreach ($lines as $l) {
                $order->items()->create([
                    'product_id' => $l['product']->id,
                    'name' => $l['product']->name,
                    'price' => $l['product']->price,
                    'quantity' => $l['qty'],
                ]);
                $l['product']->decrement('stock', $l['qty']);
            }

            return $order;
        });

        Cart::clear();
        session()->forget('ref');
        if ($referralNote) {
            session()->flash('referral_note', $referralNote);
        }
        OrderSms::placed($order);

        if ($order->payment_method === 'momo') {
            if ($url = Paystack::initialize($order)) {
                return redirect()->away($url);
            }

            return redirect()->route('track', $order)->with('placed', true)
                ->with('pay_error', "We couldn't open the Mobile Money payment page just now. Tap Pay now to try again.");
        }

        return redirect()->route('track', $order)->with('placed', true);
    }

    public function trackForm(Request $request)
    {
        if ($code = $request->query('code')) {
            $order = Order::where('code', strtoupper(trim($code)))->first();
            if ($order) {
                return redirect()->route('track', $order);
            }

            return view('shop.track-form', ['notFound' => true]);
        }

        return view('shop.track-form');
    }

    public function track(Order $order)
    {
        // Every customer gets their own link to share once they've ordered.
        $myReferral = Referrals::enabled() && $order->status !== 'cancelled'
            ? Referrer::forCustomer($order->customer_name, $order->phone)
            : null;

        return view('shop.track', ['order' => $order->load('items'), 'myReferral' => $myReferral]);
    }
}
