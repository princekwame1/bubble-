<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Referrer extends Model
{
    protected $guarded = [];

    protected $hidden = ['password'];

    protected $casts = ['password' => 'hashed'];

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function withdrawals()
    {
        return $this->hasMany(ReferralWithdrawal::class);
    }

    /** Rewards from delivered referral orders. */
    public function earned(): float
    {
        return (float) $this->orders()->where('referral_status', 'earned')->sum('referral_reward');
    }

    /** Rewards waiting on orders that haven't been delivered yet. */
    public function pendingRewards(): float
    {
        return (float) $this->orders()->where('referral_status', 'pending')->sum('referral_reward');
    }

    /** Money already sent, or requested and waiting to be sent. */
    public function withdrawn(): float
    {
        return (float) $this->withdrawals()->whereIn('status', ['pending', 'paid'])->sum('amount');
    }

    public function balance(): float
    {
        return round(max(0, $this->earned() - $this->withdrawn()), 2);
    }

    /**
     * The referrer signed in on this session, if any. The session remembers which password it
     * was opened with, so changing or resetting the password signs out every other device.
     */
    public static function current(): ?self
    {
        $referrer = ($id = session('referrer_id')) ? static::find($id) : null;

        if ($referrer && ! hash_equals((string) session('referrer_pw'), hash('sha256', (string) $referrer->password))) {
            session()->forget(['referrer_id', 'referrer_pw']);

            return null;
        }

        return $referrer;
    }

    public function firstName(): string
    {
        return strtok(trim($this->name), ' ') ?: $this->name;
    }

    public function initial(): string
    {
        return mb_strtoupper(mb_substr(trim($this->name), 0, 1)) ?: '?';
    }

    /** Find the customer's referral account by phone, creating it on first use. */
    public static function forCustomer(string $name, string $phone): self
    {
        return static::firstOrCreate(
            ['phone' => self::normalisePhone($phone)],
            ['name' => trim($name), 'code' => self::newCode($name)],
        );
    }

    /** "+233 24 123 4567", "233241234567" and "0241234567" all become "0241234567". */
    public static function normalisePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        return strlen($digits) >= 9 ? '0'.substr($digits, -9) : $digits;
    }

    public function link(): string
    {
        return url('/').'?ref='.$this->code;
    }

    private static function newCode(string $name): string
    {
        $prefix = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $name), 0, 4)) ?: 'POP';
        do {
            $code = $prefix.strtoupper(Str::random(4));
        } while (static::where('code', $code)->exists());

        return $code;
    }
}
