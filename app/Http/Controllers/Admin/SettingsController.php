<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PesapalClient;
use App\Services\StoreMailSettings;
use App\Services\StoreSettings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use UnexpectedValueException;

class SettingsController extends Controller
{
    public function index(
        StoreSettings $settings,
        StoreMailSettings $mailSettings,
        PesapalClient $pesapalClient,
    ): View {
        $values = $settings->all();

        return view('admin.settings.index', [
            'email' => [
                'admin_address' => $values['email.admin_address'] ?? '',
                'from_address' => $values['email.from_address'] ?? '',
                'from_name' => $values['email.from_name'] ?? '',
                'smtp_host' => $values['email.smtp_host'] ?? '',
                'smtp_port' => $values['email.smtp_port'] ?? '587',
                'smtp_username' => $values['email.smtp_username'] ?? '',
                'smtp_encryption' => $values['email.smtp_encryption'] ?? 'starttls',
                'password_configured' => filled($values['email.smtp_password'] ?? null),
            ],
            'pesapal' => [
                'environment' => $values['payments.pesapal.environment'] ?? 'sandbox',
                'consumer_key_configured' => filled($values['payments.pesapal.consumer_key'] ?? null),
                'consumer_secret_configured' => filled($values['payments.pesapal.consumer_secret'] ?? null),
            ],
            'emailConfigured' => $mailSettings->isConfigured(),
            'pesapalConfigured' => $pesapalClient->isConfigured(),
        ]);
    }

    public function updateEmail(Request $request, StoreSettings $settings): RedirectResponse
    {
        $validated = $request->validate([
            'admin_address' => ['required', 'email', 'max:255'],
            'from_address' => ['required', 'email', 'max:255'],
            'from_name' => ['required', 'string', 'max:120'],
            'smtp_host' => ['required', 'string', 'max:255'],
            'smtp_port' => ['required', 'integer', 'between:1,65535'],
            'smtp_username' => ['required', 'string', 'max:255'],
            'smtp_encryption' => ['required', Rule::in(['starttls', 'ssl'])],
            'smtp_password' => ['nullable', 'string', 'max:2048'],
        ]);

        $settings->putMany([
            'email.admin_address' => $validated['admin_address'],
            'email.from_address' => $validated['from_address'],
            'email.from_name' => $validated['from_name'],
            'email.smtp_host' => $validated['smtp_host'],
            'email.smtp_port' => (string) $validated['smtp_port'],
            'email.smtp_username' => $validated['smtp_username'],
            'email.smtp_encryption' => $validated['smtp_encryption'],
        ]);

        if (filled($validated['smtp_password'] ?? null)) {
            $settings->putMany(['email.smtp_password' => $validated['smtp_password']]);
        }

        return redirect()->route('admin.settings.index')->with('success', 'Email settings saved securely.');
    }

    public function testEmail(StoreMailSettings $mailSettings): RedirectResponse
    {
        if (! $mailSettings->isConfigured()) {
            return back()->withErrors([
                'email_settings' => 'Complete all email settings and save them before sending a test message.',
            ]);
        }

        try {
            $mailSettings->sendTestEmail();
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return back()->withErrors([
                'email_settings' => 'The SMTP test failed. Check the host, port, app password and encryption settings.',
            ]);
        }

        return back()->with('success', 'Test email sent to the configured store inbox.');
    }

    public function updatePesapal(Request $request, StoreSettings $settings): RedirectResponse
    {
        $validated = $request->validate([
            'environment' => ['required', Rule::in(['sandbox', 'live'])],
            'consumer_key' => ['nullable', 'string', 'max:1024'],
            'consumer_secret' => ['nullable', 'string', 'max:2048'],
        ]);

        $settings->putMany([
            'payments.pesapal.environment' => $validated['environment'],
        ]);

        $credentials = array_filter([
            'payments.pesapal.consumer_key' => $validated['consumer_key'] ?? null,
            'payments.pesapal.consumer_secret' => $validated['consumer_secret'] ?? null,
        ], fn (?string $value): bool => filled($value));

        if ($credentials !== []) {
            $settings->putMany($credentials);
        }

        return redirect()->route('admin.settings.index')->with('success', 'Pesapal settings saved securely.');
    }

    public function testPesapal(PesapalClient $pesapalClient): RedirectResponse
    {
        if (! $pesapalClient->isConfigured()) {
            return back()->withErrors([
                'pesapal_settings' => 'Save a Pesapal environment, consumer key and consumer secret first.',
            ]);
        }

        try {
            $pesapalClient->testConnection();
        } catch (ConnectionException|RequestException|InvalidArgumentException|UnexpectedValueException $exception) {
            report($exception);

            return back()->withErrors([
                'pesapal_settings' => 'Pesapal could not verify these credentials. Check the environment and merchant keys.',
            ]);
        }

        return back()->with('success', 'Pesapal credentials verified. This test did not create a transaction.');
    }
}
