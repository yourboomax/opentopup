<?php

namespace App\WhatsApp\Senders;

use App\WhatsApp\Contracts\WhatsAppSender;
use App\WhatsApp\WhatsAppException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Fonnte (https://docs.fonnte.com/api-send-message). The token comes from
 * the device page of the Fonnte dashboard.
 */
class FonnteSender implements WhatsAppSender
{
    /**
     * @param  array{base_url?: string, token?: string|null, timeout?: int}  $config
     */
    public function __construct(private array $config) {}

    public function send(string $phone, string $message): void
    {
        $token = (string) ($this->config['token'] ?? '');

        if ($token === '') {
            throw new WhatsAppException('FONNTE_TOKEN is not set.');
        }

        try {
            $response = Http::asForm()
                ->withHeaders(['Authorization' => $token])
                ->timeout($this->config['timeout'] ?? 10)
                ->post(rtrim($this->config['base_url'] ?? 'https://api.fonnte.com', '/').'/send', [
                    'target' => $phone,
                    'message' => $message,
                    // The number is already 62..., "0" stops Fonnte from
                    // prefixing it a second time.
                    'countryCode' => '0',
                ]);
        } catch (ConnectionException $e) {
            throw new WhatsAppException('Fonnte is unreachable: '.$e->getMessage(), previous: $e);
        }

        // Some Fonnte errors spell the key "Status", so match it loosely.
        $body = array_change_key_case((array) $response->json(), CASE_LOWER);

        if (! $response->successful() || ($body['status'] ?? false) !== true) {
            throw new WhatsAppException('Fonnte refused the message: '.($body['reason'] ?? 'HTTP '.$response->status()));
        }
    }
}
