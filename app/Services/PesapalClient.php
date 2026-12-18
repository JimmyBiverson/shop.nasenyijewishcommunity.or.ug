<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use UnexpectedValueException;

class PesapalClient
{
    private const SANDBOX_URL = 'https://cybqa.pesapal.com/pesapalv3/api';

    private const PRODUCTION_URL = 'https://pay.pesapal.com/v3/api';

    public function __construct(private StoreSettings $settings) {}

    public function isConfigured(): bool
    {
        $values = $this->settings->all();

        return filled($values['payments.pesapal.consumer_key'] ?? null)
            && filled($values['payments.pesapal.consumer_secret'] ?? null)
            && in_array($this->environment(), ['sandbox', 'production'], true);
    }

    public function environment(): string
    {
        $environment = $this->settings->all()['payments.pesapal.environment'] ?? 'sandbox';

        return in_array($environment, ['live', 'production'], true) ? 'production' : $environment;
    }

    public function notificationId(): ?string
    {
        $notificationId = $this->settings->all()['payments.pesapal.notification_id'] ?? null;

        return is_string($notificationId) && Str::isUuid($notificationId)
            ? strtolower($notificationId)
            : null;
    }

    public function notificationUrl(): string
    {
        return rtrim((string) config('app.url'), '/').route('pesapal.ipn', absolute: false);
    }

    public function testConnection(): void
    {
        $this->accessToken();
    }

    public function registerIpn(): string
    {
        $url = $this->publicNotificationUrl();
        $data = $this->json(
            fn (): Response => $this->request()->withToken($this->accessToken())->post('/URLSetup/RegisterIPN', [
                'url' => $url,
                'ipn_notification_type' => 'GET',
            ]),
            'IPN registration',
        );
        $notificationId = $data['ipn_id'] ?? null;

        if (
            ! is_string($notificationId)
            || ! Str::isUuid($notificationId)
            || ($data['url'] ?? null) !== $url
        ) {
            throw new UnexpectedValueException('Pesapal returned an invalid IPN registration response.');
        }

        return strtolower($notificationId);
    }

    private function accessToken(): string
    {
        $values = $this->settings->all();

        if (! $this->isConfigured()) {
            throw new InvalidArgumentException('Save the Pesapal environment and both merchant credentials first.');
        }

        $data = $this->json(
            fn (): Response => $this->request()->post('/Auth/RequestToken', [
                'consumer_key' => $values['payments.pesapal.consumer_key'],
                'consumer_secret' => $values['payments.pesapal.consumer_secret'],
            ]),
            'authentication',
        );
        $token = $data['token'] ?? null;

        if (! is_string($token) || trim($token) === '') {
            throw new UnexpectedValueException('Pesapal authentication returned no access token.');
        }

        return $token;
    }

    private function request(): PendingRequest
    {
        return Http::baseUrl($this->baseUrl())
            ->acceptJson()
            ->asJson()
            ->withOptions(['allow_redirects' => false])
            ->connectTimeout(4)
            ->timeout(10);
    }

    private function baseUrl(): string
    {
        return match ($this->environment()) {
            'sandbox' => self::SANDBOX_URL,
            'production' => self::PRODUCTION_URL,
            default => throw new InvalidArgumentException('Choose Sandbox or Production for Pesapal.'),
        };
    }

    private function publicNotificationUrl(): string
    {
        $url = $this->notificationUrl();
        $parts = parse_url($url);

        if (
            ! filter_var($url, FILTER_VALIDATE_URL)
            || ($parts['scheme'] ?? null) !== 'https'
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])
            || in_array(strtolower($parts['host'] ?? ''), ['localhost', '127.0.0.1', '[::1]'], true)
        ) {
            throw new InvalidArgumentException('Set APP_URL to the shop’s public HTTPS URL before registering its IPN.');
        }

        return $url;
    }

    /**
     * @param  callable(): Response  $request
     * @return array<string, mixed>
     */
    private function json(callable $request, string $operation): array
    {
        try {
            $response = $request();
        } catch (ConnectionException) {
            throw new RuntimeException('The shop server could not connect to Pesapal over HTTPS.');
        }

        if (! $response->successful()) {
            throw new RuntimeException("Pesapal returned HTTP {$response->status()} during {$operation}.");
        }

        $data = $response->json();

        if (! is_array($data)) {
            throw new UnexpectedValueException("Pesapal returned an invalid {$operation} response.");
        }

        $status = $data['status'] ?? null;

        if (
            ! in_array($status, [200, '200'], true)
            || filled(data_get($data, 'error.code'))
        ) {
            throw new RuntimeException("Pesapal rejected the {$operation} request (API status ".(is_scalar($status) ? $status : 'unknown').').');
        }

        return $data;
    }
}
