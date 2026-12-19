<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PesapalClient;
use App\Services\StoreDeliveryOptions;
use App\Services\StoreMailSettings;
use App\Services\StoreSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class SettingsController extends Controller
{
    public function index(
        StoreSettings $settings,
        StoreMailSettings $mailSettings,
        PesapalClient $pesapalClient,
        StoreDeliveryOptions $deliveryOptions,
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
                'environment' => $pesapalClient->environment(),
                'notification_id' => $pesapalClient->notificationId(),
                'notification_url' => $pesapalClient->notificationUrl(),
                'consumer_key_configured' => filled($values['payments.pesapal.consumer_key'] ?? null),
                'consumer_secret_configured' => filled($values['payments.pesapal.consumer_secret'] ?? null),
            ],
            'emailConfigured' => $mailSettings->isConfigured(),
            'pesapalConfigured' => $pesapalClient->isConfigured(),
            'delivery' => [
                'zones' => $deliveryOptions->zonesAsText(),
                'terms' => $deliveryOptions->fulfillmentTerms(),
                'configured' => $deliveryOptions->isConfigured(),
            ],
        ]);
    }

    public function updateDelivery(Request $request, StoreDeliveryOptions $deliveryOptions): RedirectResponse
    {
        $validated = $request->validate([
            'delivery_zones' => ['nullable', 'string', 'max:6000'],
            'fulfillment_terms' => ['nullable', 'string', 'max:5000'],
        ]);

        $deliveryOptions->save(
            $validated['delivery_zones'] ?? '',
            $validated['fulfillment_terms'] ?? '',
        );

        return redirect()->route('admin.settings.index')->with('success', 'Delivery options saved. Paid checkout is available only when delivery areas and terms are complete.');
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

    public function updatePesapal(
        Request $request,
        StoreSettings $settings,
        PesapalClient $pesapalClient,
    ): RedirectResponse {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'environment' => ['required', Rule::in(['sandbox', 'production'])],
            'consumer_key' => ['nullable', 'required_with:consumer_secret', 'string', 'max:1024'],
            'consumer_secret' => ['nullable', 'required_with:consumer_key', 'string', 'max:2048'],
            'notification_id' => ['nullable', 'uuid'],
            'register_ipn' => ['sometimes', 'boolean'],
        ]);
        $existing = $settings->all();
        $environmentChanged = $validated['environment'] !== $this->pesapalEnvironment($existing['payments.pesapal.environment'] ?? 'sandbox');
        $hasNewCredentials = filled($validated['consumer_key'] ?? null) || filled($validated['consumer_secret'] ?? null);

        if ($environmentChanged && ! $hasNewCredentials) {
            throw ValidationException::withMessages([
                'consumer_key' => 'Enter the credentials issued for the selected Pesapal environment.',
            ]);
        }

        $consumerKey = filled($validated['consumer_key'] ?? null)
            ? $validated['consumer_key']
            : ($existing['payments.pesapal.consumer_key'] ?? '');
        $consumerSecret = filled($validated['consumer_secret'] ?? null)
            ? $validated['consumer_secret']
            : ($existing['payments.pesapal.consumer_secret'] ?? '');
        $notificationId = $validated['notification_id'] ?? null;

        if (blank($notificationId) && ! $environmentChanged && ! $hasNewCredentials) {
            $notificationId = $existing['payments.pesapal.notification_id'] ?? null;
        }

        if ($request->boolean('register_ipn')) {
            $notificationId = null;
        }

        $settings->putMany([
            'payments.pesapal.environment' => $validated['environment'],
            'payments.pesapal.consumer_key' => $consumerKey,
            'payments.pesapal.consumer_secret' => $consumerSecret,
            'payments.pesapal.notification_id' => $notificationId ?? '',
        ]);

        if ($request->boolean('register_ipn')) {
            try {
                $notificationId = $pesapalClient->registerIpn();
            } catch (InvalidArgumentException|RuntimeException $exception) {
                return back()->withErrors([
                    'pesapal_settings' => $exception->getMessage(),
                ]);
            }

            $settings->putMany([
                'payments.pesapal.notification_id' => $notificationId,
            ]);
        }

        return redirect()->route('admin.settings.index')->with(
            'success',
            $request->boolean('register_ipn')
                ? 'Pesapal settings saved and the shop IPN registered.'
                : 'Pesapal settings saved securely.',
        );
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
        } catch (InvalidArgumentException|RuntimeException $exception) {
            return back()->withErrors([
                'pesapal_settings' => $exception->getMessage(),
            ]);
        }

        return back()->with('success', 'Pesapal credentials verified. This test did not create a transaction.');
    }

    private function pesapalEnvironment(string $environment): string
    {
        return in_array($environment, ['live', 'production'], true) ? 'production' : $environment;
    }
}
