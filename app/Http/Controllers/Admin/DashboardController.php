<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $paid = Order::where('status', '!=', 'cancelled');

        $days = collect(range(6, 0))->map(function ($d) {
            $day = now()->subDays($d);

            return [
                'label' => $day->format('D'),
                'total' => (float) Order::where('status', '!=', 'cancelled')->whereDate('created_at', $day->toDateString())->sum('total'),
            ];
        });

        return view('admin.home', [
            'counts' => [
                'revenue' => (float) (clone $paid)->sum('total'),
                'orders' => Order::count(),
                'today' => Order::whereDate('created_at', today())->count(),
                'pending' => Order::whereIn('status', ['pending', 'confirmed', 'out_for_delivery'])->count(),
                'low_stock' => Product::where('stock', '<', 10)->count(),
            ],
            'days' => $days,
            'recent' => Order::latest()->take(6)->get(),
            'top' => OrderItem::selectRaw('name, SUM(quantity) as qty, SUM(quantity * price) as revenue')
                ->whereHas('order', fn ($q) => $q->where('status', '!=', 'cancelled'))
                ->groupBy('name')->orderByDesc('qty')->take(5)->get(),
            'zones' => Order::selectRaw('zone_name, COUNT(*) as c')->groupBy('zone_name')->orderByDesc('c')->take(5)->get(),
        ]);
    }
}
