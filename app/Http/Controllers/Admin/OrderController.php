<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\OrderSms;
use App\Support\Referrals;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = Order::query()
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w
                ->where('code', 'like', "%$s%")->orWhere('customer_name', 'like', "%$s%")->orWhere('phone', 'like', "%$s%")))
            ->latest()->paginate(15)->withQueryString();

        $counts = Order::selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('admin.orders.index', compact('orders', 'counts'));
    }

    public function show(Order $order)
    {
        return view('admin.orders.show', ['order' => $order->load('items', 'referrer', 'smsMessages')]);
    }

    public function updateStatus(Request $request, Order $order)
    {
        $data = $request->validate(['status' => 'required|in:'.implode(',', array_keys(Order::STATUSES))]);

        if ($data['status'] === 'cancelled' && $order->status !== 'cancelled') {
            foreach ($order->items as $item) {
                $item->product?->increment('stock', $item->quantity);
            }
        }
        $changed = $order->status !== $data['status'];
        $order->update($data);

        if ($changed) {
            OrderSms::statusChanged($order);
            Referrals::sync($order);
        }

        return back()->with('status', "Order {$order->code} marked as {$order->status_label}.");
    }
}
