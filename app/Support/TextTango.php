<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sends SMS through TextTango (https://app.texttango.com/api/v2).
 *
 * Uses the documented campaigns endpoint: POST /campaigns with
 * { from, campaign_name, body, to: ["+233…"] } and a Bearer token.
 *
 * Never throws: an SMS failure must not break checkout or the dashboard.
 * Without a token (local dev) messages are written to the log instead.
 */
class TextTango
{
    public static function enabled(): bool
    {
        return (bool) config('services.texttango.token');
    }

    /** Turn 024 123 4567 / 233241234567 / +233241234567 into +233241234567. */
    public static function normalize(string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        if (str_starts_with($digits, '233') && strlen($digits) === 12) {
            return '+'.$digits;
        }
        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            return '+233'.substr($digits, 1);
        }
        if (strlen($digits) === 9) {
            return '+233'.$digits;
        }

        return null;
    }

    /**
     * @param  string|array<int, string>  $to
     */
    public static function send(string|array $to, string $message, string $label = 'BubblePop order update'): bool
    {
        $numbers = collect((array) $to)->map(fn ($n) => self::normalize((string) $n))->filter()->unique()->values()->all();

        if (! $numbers) {
            Log::warning('TextTango: no valid phone number', ['to' => $to]);

            return false;
        }

        if (! self::enabled()) {
            Log::info('TextTango (not configured, SMS not sent)', ['to' => $numbers, 'message' => $message]);

            return false;
        }

        try {
            $response = Http::withToken(config('services.texttango.token'))
                ->acceptJson()
                ->asJson()
                ->timeout(15)
                ->retry(2, 500, throw: false)
                ->post(rtrim(config('services.texttango.base_url'), '/').'/'.ltrim(config('services.texttango.send_path'), '/'), [
                    'from' => config('services.texttango.sender'),
                    'campaign_name' => $label,
                    'body' => $message,
                    'to' => $numbers,
                ]);

            if ($response->successful()) {
                Log::info('TextTango: SMS sent', ['to' => $numbers, 'id' => $response->json('data.id')]);

                return true;
            }

            Log::error('TextTango: send failed', ['to' => $numbers, 'status' => $response->status(), 'body' => $response->json() ?? $response->body()]);
        } catch (Throwable $e) {
            Log::error('TextTango: request error', ['to' => $numbers, 'error' => $e->getMessage()]);
        }

        return false;
    }
}
