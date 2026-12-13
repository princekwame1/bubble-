<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReferralWithdrawal extends Model
{
    public const NETWORKS = ['mtn' => 'MTN MoMo', 'telecel' => 'Telecel Cash', 'airteltigo' => 'AirtelTigo Money'];

    public const STATUSES = ['pending' => 'Pending', 'paid' => 'Paid', 'rejected' => 'Rejected'];

    protected $guarded = [];

    protected $casts = ['processed_at' => 'datetime'];

    public function referrer()
    {
        return $this->belongsTo(Referrer::class);
    }

    public function getNetworkLabelAttribute(): string
    {
        return self::NETWORKS[$this->momo_network] ?? $this->momo_network;
    }
}
