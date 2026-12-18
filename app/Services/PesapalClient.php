<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use UnexpectedValueException;

class PesapalClient
{
    public function __construct(private StoreSettings $settings) {}

    public function isConfigured(): bool
    {
        $values = $this->settings->all();

        return filled($values['payments.pesapal.consumer_key'] ?? null)
            && filled($values['payments.pesapal.consumer_secret'] ?? null)
            && in_array($values['payments.pesapal.environment'] ?? null, ['sandbox', 'live'], true);
    }

    public function testConnection(): void
    {
        $values = $this->settings->all();

        if (! $this->isConfigured()) {
            throw new InvalidArgumentException('Save the Pesapal environment and both credentials first.');
        }

        $baseUrl = match ($values['payments.pesapal.environment']) {
            'sandbox' => 'https://cybqa.pesapal.com/pesapalv3',
            'live' => 'https://pay.pesapal.com/v3',
            default => throw new InvalidArgumentException('Choose a supported Pesapal environment.'),
        };

        $response = Http::acceptJson()
            ->asJson()
            ->connectTimeout(3)
            ->timeout(8)
            ->post($baseUrl.'/api/Auth/RequestToken', [
                'consumer_key' => $values['payments.pesapal.consumer_key'],
                'consumer_secret' => $values['payments.pesapal.consumer_secret'],
            ])
            ->throw();

        $token = $response->json('token');

        if (! is_string($token) || trim($token) === '') {
            throw new UnexpectedValueException('Pesapal did not return an access token.');
        }
    }
}
