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
                'current_password' => 'password',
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

    public function test_admin_can_save_production_credentials_and_register_the_shop_ipn(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        config(['app.url' => 'https://shop.example']);
        Http::preventStrayRequests();
        Http::fake([
            'https://pay.pesapal.com/v3/api/Auth/RequestToken' => Http::response([
                'status' => '200',
                'token' => 'production-access-token',
            ]),
            'https://pay.pesapal.com/v3/api/URLSetup/GetIpnList' => Http::response([]),
            'https://pay.pesapal.com/v3/api/URLSetup/RegisterIPN' => Http::response([
                'status' => '200',
                'url' => 'https://shop.example/payments/pesapal/ipn',
                'ipn_id' => '8f69231f-e317-46b8-b16c-f9ac50cecc6b',
            ]),
        ]);

        $this->actingAs($admin)
            ->put(route('admin.settings.pesapal.update'), [
                'environment' => 'production',
                'consumer_key' => 'production-merchant-key',
                'consumer_secret' => 'production-merchant-secret',
                'current_password' => 'password',
                'register_ipn' => '1',
            ])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('success', 'Pesapal settings saved and the shop IPN registered.');

        $this->assertSame('production', app(StoreSettings::class)->all()['payments.pesapal.environment']);
        $this->assertSame('8f69231f-e317-46b8-b16c-f9ac50cecc6b', app(StoreSettings::class)->all()['payments.pesapal.notification_id']);
        Http::assertSentCount(3);
        Http::assertSent(fn (ClientRequest $request): bool => str_ends_with($request->url(), '/URLSetup/RegisterIPN')
            && $request->hasHeader('Authorization', 'Bearer production-access-token')
            && $request['url'] === 'https://shop.example/payments/pesapal/ipn'
            && $request['ipn_notification_type'] === 'GET');
    }

    public function test_registering_an_existing_shop_ipn_reuses_its_id(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        config(['app.url' => 'https://shop.example']);
        Http::preventStrayRequests();
        Http::fake([
            'https://cybqa.pesapal.com/pesapalv3/api/Auth/RequestToken' => Http::response([
                'status' => '200',
                'token' => 'sandbox-access-token',
            ]),
            'https://cybqa.pesapal.com/pesapalv3/api/URLSetup/GetIpnList' => Http::response([
                [
                    'url' => 'https://shop.example/payments/pesapal/ipn',
                    'ipn_id' => '8f69231f-e317-46b8-b16c-f9ac50cecc6b',
                    'status' => '200',
                ],
            ]),
        ]);

        $this->actingAs($admin)
            ->put(route('admin.settings.pesapal.update'), [
                'environment' => 'sandbox',
                'consumer_key' => 'sandbox-merchant-key',
                'consumer_secret' => 'sandbox-merchant-secret',
                'current_password' => 'password',
                'register_ipn' => '1',
            ])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('success', 'Pesapal settings saved and the shop IPN registered.');

        $this->assertSame(
            '8f69231f-e317-46b8-b16c-f9ac50cecc6b',
            app(StoreSettings::class)->all()['payments.pesapal.notification_id'],
        );
        Http::assertSentCount(2);
    }

    public function test_production_settings_require_new_credentials_when_changing_environment(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        app(StoreSettings::class)->putMany([
            'payments.pesapal.environment' => 'sandbox',
            'payments.pesapal.consumer_key' => 'sandbox-merchant-key',
            'payments.pesapal.consumer_secret' => 'sandbox-merchant-secret',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.settings.index'))
            ->put(route('admin.settings.pesapal.update'), [
                'environment' => 'production',
                'current_password' => 'password',
            ])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHasErrors('consumer_key');

        $this->assertSame('sandbox', app(StoreSettings::class)->all()['payments.pesapal.environment']);
    }

    public function test_admin_password_confirmation_is_required_before_saving_pesapal_settings(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->from(route('admin.settings.index'))
            ->put(route('admin.settings.pesapal.update'), [
                'environment' => 'sandbox',
                'consumer_key' => 'merchant-key',
                'consumer_secret' => 'merchant-secret',
                'current_password' => 'incorrect-password',
            ])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHasErrors('current_password');

        $this->assertDatabaseMissing('store_settings', [
            'key' => 'payments.pesapal.consumer_key',
        ]);
        $this->assertArrayNotHasKey('current_password', session('_old_input', []));
    }

    public function test_pesapal_settings_show_the_shop_ipn_url_and_saved_notification_id(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        config(['app.url' => 'https://shop.example']);
        app(StoreSettings::class)->putMany([
            'payments.pesapal.notification_id' => '8f69231f-e317-46b8-b16c-f9ac50cecc6b',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('https://shop.example/payments/pesapal/ipn')
            ->assertSee('8f69231f-e317-46b8-b16c-f9ac50cecc6b')
            ->assertSee('Confirm your admin password')
            ->assertSee('Save and register notification URL');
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

    public function test_admin_sees_the_pesapal_http_status_when_credentials_are_rejected(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        app(StoreSettings::class)->putMany([
            'payments.pesapal.environment' => 'production',
            'payments.pesapal.consumer_key' => 'production-merchant-key',
            'payments.pesapal.consumer_secret' => 'production-merchant-secret',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://pay.pesapal.com/v3/api/Auth/RequestToken' => Http::response([
                'status' => '401',
                'error' => ['code' => 'invalid_credentials'],
            ], 401),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.settings.pesapal.test'))
            ->assertRedirect()
            ->assertSessionHasErrors([
                'pesapal_settings' => 'Pesapal returned HTTP 401 during authentication.',
            ]);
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
