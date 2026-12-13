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
    /**
     * Messages with this label carry a one-time code. TextTango refuses codes on
     * the campaigns endpoint, so they go one number at a time to
     * POST /sms/transactional/send with sms_type=otp.
     */
    public const OTP_LABEL = 'Referral sign-in';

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
        return self::deliver($to, $message, $label)['status'] === 'sent';
    }

    /**
     * Send and report what happened, for the dashboard's SMS log.
     *
     * @param  string|array<int, string>  $to
     * @return array{status: 'sent'|'failed'|'skipped', id?: ?string, error?: string}
     */
    public static function deliver(string|array $to, string $message, string $label = 'BubblePop order update'): array
    {
        $numbers = collect((array) $to)->map(fn ($n) => self::normalize((string) $n))->filter()->unique()->values()->all();

        if (! $numbers) {
            Log::warning('TextTango: no valid phone number', ['to' => $to]);

            return ['status' => 'failed', 'error' => 'No valid Ghana phone number.'];
        }

        if (! self::enabled()) {
            Log::info('TextTango (not configured, SMS not sent)', ['to' => $numbers, 'message' => $message]);

            return ['status' => 'skipped', 'error' => 'TextTango is not configured (TEXTTANGO_TOKEN is empty).'];
        }

        try {
            $http = Http::withToken(config('services.texttango.token'))
                ->acceptJson()
                ->asJson()
                ->timeout(15)
                ->retry(2, 500, throw: false);
            $base = rtrim(config('services.texttango.base_url'), '/');

            if ($label === self::OTP_LABEL) {
                foreach ($numbers as $number) {
                    $response = $http->post($base.'/sms/transactional/send', [
                        'from' => config('services.texttango.otp_sender') ?: config('services.texttango.sender'),
                        'to' => $number,
                        'message' => $message,
                        'sms_type' => 'otp',
                    ]);
                    if (! $response->successful()) {
                        break;
                    }
                }
            } else {
                $response = $http->post($base.'/'.ltrim(config('services.texttango.send_path'), '/'), [
                    'from' => config('services.texttango.sender'),
                    'campaign_name' => $label,
                    'body' => $message,
                    'to' => $numbers,
                ]);
            }

            if ($response->successful()) {
                $id = $response->json('data.id') ?? $response->json('id');
                Log::info('TextTango: SMS sent', ['to' => $numbers, 'id' => $id]);

                return ['status' => 'sent', 'id' => $id !== null ? (string) $id : null];
            }

            $body = $response->json() ?? $response->body();
            Log::error('TextTango: send failed', ['to' => $numbers, 'status' => $response->status(), 'body' => $body]);

            $detail = is_array($body)
                ? ($body['errors'][0]['detail'] ?? $body['errors'][0]['title'] ?? $body['message'] ?? json_encode($body))
                : $body;

            return ['status' => 'failed', 'error' => mb_strimwidth("HTTP {$response->status()}: {$detail}", 0, 500, '…')];
        } catch (Throwable $e) {
            Log::error('TextTango: request error', ['to' => $numbers, 'error' => $e->getMessage()]);

            return ['status' => 'failed', 'error' => mb_strimwidth($e->getMessage(), 0, 500, '…')];
        }
    }
}
