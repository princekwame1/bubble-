<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Key/value settings editable from the dashboard. Values are encrypted at rest.
 */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    protected $casts = ['value' => 'encrypted'];

    private const CACHE_KEY = 'settings.all';

    /** All settings as [key => value]; empty if the table doesn't exist yet. */
    public static function values(): array
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, function () {
                if (! Schema::hasTable('settings')) {
                    return [];
                }

                return static::query()->get()->pluck('value', 'key')->all();
            });
        } catch (Throwable) {
            return [];
        }
    }

    public static function get(string $key, $default = null)
    {
        $value = self::values()[$key] ?? null;

        return $value === null || $value === '' ? $default : $value;
    }

    public static function put(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget(self::CACHE_KEY);
    }

    /** Settings that override config values at boot: setting key => config key. */
    public const CONFIG_MAP = [
        'paystack.secret_key' => 'services.paystack.secret_key',
        'paystack.public_key' => 'services.paystack.public_key',
    ];

    public static function applyToConfig(): void
    {
        foreach (self::CONFIG_MAP as $setting => $config) {
            if (($value = self::get($setting)) !== null) {
                config([$config => $value]);
            }
        }
    }
}
