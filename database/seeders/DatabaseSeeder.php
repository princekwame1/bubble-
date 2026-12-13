<?php

namespace Database\Seeders;

use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['email' => 'admin@bubbleblast.test'], [
            'name' => 'Bubble Admin',
            'password' => bcrypt('password'),
        ]);

        $products = [
            ['Blaster 10', 'The original. 10 wands, a storm of bubbles.', 149, 189, 40, 'Bestseller', '#1e88e5', 'img/bubble-gun.png'],
            ['Glow Blaster', 'LED lights inside — bubbles that glow at night.', 189, 229, 25, 'New', '#ffc22e', 'img/bubble-gun.png'],
            ['Mini Pop', 'Pocket size for little hands (3+).', 89, null, 60, null, '#ff7a1a', 'img/bubble-gun.png'],
            ['Party Pack x3', 'Three blasters + 3 refills. Made for birthdays.', 399, 480, 15, 'Save ₵48', '#8e5cff', 'img/bubble-gun.png'],
            ['Bubble Refill 1L', 'Non-toxic, tear-free solution. Big, strong bubbles.', 39, null, 120, null, '#20c997', 'img/bubble-gun.png'],
            ['Refill 3-Pack', 'Three 1L bottles. Never run dry.', 99, 117, 80, null, '#ff4d8d', 'img/bubble-gun.png'],
        ];

        foreach ($products as [$name, $tagline, $price, $compare, $stock, $badge, $color, $image]) {
            Product::updateOrCreate(['slug' => Str::slug($name)], [
                'name' => $name,
                'tagline' => $tagline,
                'description' => $tagline.' Rechargeable via USB-C, leak-proof bottle, one-button trigger. Delivered to your door anywhere in Accra.',
                'price' => $price,
                'compare_price' => $compare,
                'stock' => $stock,
                'badge' => $badge,
                'color' => $color,
                'image' => $image,
            ]);
        }

        $zones = [
            ['Osu / Labone / Cantonments', 25, 'Same day'],
            ['East Legon / Airport', 25, 'Same day'],
            ['Spintex / Baatsona', 30, 'Same day'],
            ['Madina / Adenta', 30, 'Same day'],
            ['Achimota / Dome / Kwabenya', 30, 'Same day'],
            ['Dansoman / Kaneshie / Mataheko', 30, 'Same day'],
            ['Lapaz / Kwashieman / Awoshie', 35, 'Next day'],
            ['Tema / Community 1–25', 40, 'Next day'],
            ['Kasoa', 45, 'Next day'],
        ];
        foreach ($zones as [$name, $fee, $eta]) {
            DeliveryZone::updateOrCreate(['name' => $name], ['fee' => $fee, 'eta' => $eta]);
        }

        if (Order::count() === 0) {
            $names = ['Ama Mensah', 'Kwame Boateng', 'Efua Owusu', 'Yaw Asante', 'Akosua Darko', 'Kofi Annan-Ofori', 'Abena Sarpong', 'Kojo Addo'];
            $statuses = array_keys(Order::STATUSES);
            $zoneModels = DeliveryZone::all();
            $productModels = Product::all();
            foreach ($names as $i => $n) {
                $zone = $zoneModels->random();
                $p = $productModels->random();
                $qty = rand(1, 3);
                $sub = $p->price * $qty;
                $order = Order::create([
                    'code' => 'BB-'.strtoupper(Str::random(6)),
                    'customer_name' => $n,
                    'phone' => '024'.rand(1000000, 9999999),
                    'delivery_zone_id' => $zone->id,
                    'zone_name' => $zone->name,
                    'address' => 'House '.rand(1, 60).', '.explode(' /', $zone->name)[0],
                    'payment_method' => $i % 2 ? 'momo' : 'cod',
                    'subtotal' => $sub,
                    'delivery_fee' => $zone->fee,
                    'total' => $sub + $zone->fee,
                    'status' => $statuses[$i % count($statuses)],
                    'created_at' => now()->subHours($i * 9),
                ]);
                $order->items()->create(['product_id' => $p->id, 'name' => $p->name, 'price' => $p->price, 'quantity' => $qty]);
            }
        }
    }
}
