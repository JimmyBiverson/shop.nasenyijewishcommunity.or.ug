<?php

namespace Tests\Feature\Admin;

use App\Mail\StoreTestMail;
use App\Models\User;
use App\Services\StoreSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SettingsControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_store_settings(): void
    {
        $this->get(route('admin.settings.index'))
            ->assertRedirect(route('login'));
    }

    public function test_customer_is_forbidden_from_store_settings(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('admin.settings.index'))
            ->assertForbidden();
    }

    public function test_admin_saves_encrypted_credentials_and_blank_fields_preserve_saved_passwords(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $emailSettings = [
            'admin_address' => 'store@example.com',
            'from_address' => 'hello@example.com',
            'from_name' => 'Nasenyi Store',
            'smtp_host' => 'smtp.example.com',
            'smtp_port' => '587',
            'smtp_username' => 'hello@example.com',
            'smtp_encryption' => 'starttls',
            'smtp_password' => 'smtp-secret-value',
        ];

        $this->actingAs($admin)
            ->put(route('admin.settings.email.update'), $emailSettings)
            ->assertRedirect(route('admin.settings.index'));

        $this->actingAs($admin)
            ->put(route('admin.settings.pesapal.update'), [
                'environment' => 'sandbox',
                'consumer_key' => 'merchant-key-value',
                'consumer_secret' => 'pesapal-secret-value',
            ])
            ->assertRedirect(route('admin.settings.index'));

        $this->actingAs($admin)
            ->put(route('admin.settings.email.update'), array_merge($emailSettings, ['smtp_password' => '']))
            ->assertRedirect(route('admin.settings.index'));

        $settings = app(StoreSettings::class)->all();
        $encryptedSmtpPassword = DB::table('store_settings')->where('key', 'email.smtp_password')->value('value');
        $encryptedPesapalSecret = DB::table('store_settings')->where('key', 'payments.pesapal.consumer_secret')->value('value');

        $this->assertSame('smtp-secret-value', $settings['email.smtp_password']);
        $this->assertSame('pesapal-secret-value', $settings['payments.pesapal.consumer_secret']);
        $this->assertNotSame('smtp-secret-value', $encryptedSmtpPassword);
        $this->assertNotSame('pesapal-secret-value', $encryptedPesapalSecret);
        $this->assertStringNotContainsString('smtp-secret-value', $encryptedSmtpPassword);
        $this->assertStringNotContainsString('pesapal-secret-value', $encryptedPesapalSecret);

        $this->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('Saved — leave blank to keep it')
            ->assertDontSee('smtp-secret-value')
            ->assertDontSee('pesapal-secret-value');
    }

    public function test_admin_can_test_pesapal_credentials_without_creating_a_payment(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        app(StoreSettings::class)->putMany([
            'payments.pesapal.environment' => 'sandbox',
            'payments.pesapal.consumer_key' => 'sandbox-merchant-key',
            'payments.pesapal.consumer_secret' => 'sandbox-merchant-secret',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://cybqa.pesapal.com/pesapalv3/api/Auth/RequestToken' => Http::response([
                'token' => 'short-lived-test-token',
                'status' => '200',
            ]),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.settings.pesapal.test'))
            ->assertRedirect()
            ->assertSessionHas('success', 'Pesapal credentials verified. This test did not create a transaction.');

        Http::assertSentCount(1);
        Http::assertSent(fn (ClientRequest $request): bool => $request->method() === 'POST'
            && $request->url() === 'https://cybqa.pesapal.com/pesapalv3/api/Auth/RequestToken'
            && $request['consumer_key'] === 'sandbox-merchant-key'
            && $request['consumer_secret'] === 'sandbox-merchant-secret');
    }

    public function test_admin_receives_a_visible_error_when_pesapal_returns_no_token(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        app(StoreSettings::class)->putMany([
            'payments.pesapal.environment' => 'sandbox',
            'payments.pesapal.consumer_key' => 'sandbox-merchant-key',
            'payments.pesapal.consumer_secret' => 'sandbox-merchant-secret',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://cybqa.pesapal.com/pesapalv3/api/Auth/RequestToken' => Http::response([
                'token' => null,
                'status' => '200',
            ]),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.settings.pesapal.test'))
            ->assertRedirect()
            ->assertSessionHasErrors('pesapal_settings');
    }

    public function test_admin_can_send_a_test_email_to_the_configured_store_inbox(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        app(StoreSettings::class)->putMany([
            'email.admin_address' => 'store@example.com',
            'email.from_address' => 'hello@example.com',
            'email.from_name' => 'Nasenyi Store',
            'email.smtp_host' => 'smtp.example.com',
            'email.smtp_port' => '587',
            'email.smtp_username' => 'hello@example.com',
            'email.smtp_password' => 'smtp-app-password',
            'email.smtp_encryption' => 'starttls',
        ]);
        Mail::fake();

        $this->actingAs($admin)
            ->post(route('admin.settings.email.test'))
            ->assertRedirect()
            ->assertSessionHas('success', 'Test email sent to the configured store inbox.');

        Mail::assertSent(StoreTestMail::class, fn (StoreTestMail $mail): bool => $mail->hasTo('store@example.com'));
    }

    public function test_invalid_email_settings_do_not_flash_passwords_back_to_the_session(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->from(route('admin.settings.index'))
            ->actingAs($admin)
            ->put(route('admin.settings.email.update'), [
                'admin_address' => 'store@example.com',
                'from_address' => 'hello@example.com',
                'from_name' => 'Nasenyi Store',
                'smtp_host' => '',
                'smtp_port' => '587',
                'smtp_username' => 'hello@example.com',
                'smtp_encryption' => 'starttls',
                'smtp_password' => 'do-not-flash-this-password',
            ])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHasErrors('smtp_host');

        $this->assertArrayNotHasKey('smtp_password', session('_old_input', []));
    }
}
