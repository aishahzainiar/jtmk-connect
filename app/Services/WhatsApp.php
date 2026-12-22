<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends WhatsApp messages through Fonnte or Wablas. Without a token nothing is sent.
 */
class WhatsApp
{
    public function enabled(): bool
    {
        return in_array(config('services.whatsapp.driver'), ['fonnte', 'wablas'], true)
            && filled(config('services.whatsapp.token'));
    }

    /**
     * A Malaysian number in international form without "+", such as 60123456789, or null when it cannot be one.
     */
    public static function normalise(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone) ?? '';
        $country = (string) config('services.whatsapp.country_code', '60');

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '0')) {
            $digits = $country.substr($digits, 1);
        } elseif (! str_starts_with($digits, $country) && strlen($digits) <= 10) {
            $digits = $country.$digits;
        }

        return strlen($digits) >= 10 && strlen($digits) <= 15 ? $digits : null;
    }

    /**
     * One message to several numbers, in one request.
     *
     * @param  list<string>  $phones  Normalised numbers.
     */
    public function send(array $phones, string $message): void
    {
        $phones = array_values(array_unique($phones));

        if ($phones === [] || ! $this->enabled()) {
            return;
        }

        $token = (string) config('services.whatsapp.token');

        $response = config('services.whatsapp.driver') === 'fonnte'
            ? Http::asForm()->withHeaders(['Authorization' => $token])->timeout(20)
                ->post('https://api.fonnte.com/send', [
                    'target' => implode(',', $phones),
                    'message' => $message,
                    // The numbers already carry their country code.
                    'countryCode' => '0',
                ])
            : Http::withHeaders(['Authorization' => $token])->timeout(20)
                ->post(rtrim((string) config('services.whatsapp.wablas_url'), '/').'/api/v2/send-message', [
                    'data' => array_map(fn (string $phone): array => ['phone' => $phone, 'message' => $message], $phones),
                ]);

        if ($response->failed() || $response->json('status') === false) {
            Log::warning('WhatsApp notification was not sent.', ['status' => $response->status(), 'body' => $response->body()]);
        }
    }
}
