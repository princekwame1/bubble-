<?php

namespace App\Models;

use App\Support\TextTango;
use Illuminate\Database\Eloquent\Model;

/**
 * One text BubblePop tried to send, so the dashboard can show what reached
 * TextTango, what failed and why, and send it again.
 */
class SmsMessage extends Model
{
    public const STATUSES = [
        'queued' => 'Queued',
        'sent' => 'Sent',
        'failed' => 'Failed',
        'skipped' => 'Not sent',
    ];

    protected $guarded = [];

    protected $casts = ['sent_at' => 'datetime'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /** @param  string|array<int, string>  $to */
    public static function record(string|array $to, string $body, string $label, ?Order $order = null): self
    {
        return self::create([
            'order_id' => $order?->id,
            'to' => implode(', ', (array) $to),
            'label' => $label,
            'body' => $body,
        ]);
    }

    /** Send (or re-send) through TextTango and store the outcome. */
    public function deliver(): bool
    {
        $result = TextTango::deliver(array_map('trim', explode(',', $this->to)), $this->body, $this->label);

        $this->forceFill([
            'status' => $result['status'],
            'provider_id' => $result['id'] ?? $this->provider_id,
            'error' => $result['error'] ?? null,
            'attempts' => $this->attempts + 1,
            'sent_at' => $result['status'] === 'sent' ? now() : $this->sent_at,
        ])->save();

        return $result['status'] === 'sent';
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function canResend(): bool
    {
        return $this->status !== 'queued' || $this->created_at?->lt(now()->subMinutes(2));
    }
}
