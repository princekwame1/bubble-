<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryZone extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean', 'fee' => 'decimal:2'];
}
