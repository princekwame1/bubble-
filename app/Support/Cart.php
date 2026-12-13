<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Collection;

/** Session cart: [product_id => quantity]. */
class Cart
{
    public static function raw(): array
    {
        return session('cart', []);
    }

    public static function put(int $productId, int $qty): void
    {
        $cart = self::raw();
        if ($qty <= 0) {
            unset($cart[$productId]);
        } else {
            $cart[$productId] = min($qty, 20);
        }
        session(['cart' => $cart]);
    }

    public static function add(int $productId, int $qty = 1): void
    {
        self::put($productId, (self::raw()[$productId] ?? 0) + $qty);
    }

    public static function clear(): void
    {
        session()->forget('cart');
    }

    public static function count(): int
    {
        return array_sum(self::raw());
    }

    /** @return Collection<int, array{product: Product, qty: int, line: float}> */
    public static function lines(): Collection
    {
        $cart = self::raw();
        $products = Product::whereIn('id', array_keys($cart))->where('is_active', true)->get();

        return $products->map(fn (Product $p) => [
            'product' => $p,
            'qty' => $cart[$p->id],
            'line' => (float) $p->price * $cart[$p->id],
        ])->values();
    }

    public static function subtotal(): float
    {
        return (float) self::lines()->sum('line');
    }
}
