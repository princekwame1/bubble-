<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean', 'price' => 'decimal:2', 'compare_price' => 'decimal:2'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }
}
