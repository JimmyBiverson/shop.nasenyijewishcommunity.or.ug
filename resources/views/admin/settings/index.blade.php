@extends('layouts.admin')

@section('title', 'Settings | Nasenyi Store Administration')

@section('content')
<header class="admin-page-heading">
    <div>
        <p class="eyebrow">Store settings</p>
        <h1>Email & payments</h1>
        <p>Configure delivery notifications and the store's Pesapal merchant connection.</p>
    </div>
</header>

<section class="settings-panel" aria-labelledby="email-settings-heading">
    <div class="settings-panel-heading">
        <div>
            <p class="eyebrow">Notifications</p>
            <h2 id="email-settings-heading">Email delivery</h2>
        </div>
        <span class="status-pill {{ $emailConfigured ? 'status-live' : 'status-draft' }}">
            {{ $emailConfigured ? 'SMTP details saved' : 'Not configured' }}
        </span>
    </div>
    <p class="settings-intro">Customers receive an account welcome email, and the store inbox receives new-customer and order notices with a reply-to address. Payment confirmations are sent after Pesapal verification.</p>

    <form class="admin-product-form settings-form" action="{{ route('admin.settings.email.update') }}" method="POST">
        @csrf
        @method('PUT')
        <div class="form-section">
            <h3>Store inbox and sender</h3>
            <div class="form-grid">
                <label for="admin_address">Store notification email
                    <input id="admin_address" name="admin_address" type="email" value="{{ old('admin_address', $email['admin_address']) }}" autocomplete="email" required>
                </label>
                <label for="from_address">Sender email
                    <input id="from_address" name="from_address" type="email" value="{{ old('from_address', $email['from_address']) }}" autocomplete="email" required>
                </label>
                <label for="from_name">Sender name
                    <input id="from_name" name="from_name" type="text" value="{{ old('from_name', $email['from_name']) }}" maxlength="120" required>
                </label>
            </div>
        </div>

        <div class="form-section">
            <h3>SMTP account</h3>
            <div class="form-grid form-grid-three">
                <label for="smtp_host">SMTP host
                    <input id="smtp_host" name="smtp_host" type="text" value="{{ old('smtp_host', $email['smtp_host']) }}" placeholder="smtp.gmail.com" autocomplete="off" required>
                </label>
                <label for="smtp_port">Port
                    <input id="smtp_port" name="smtp_port" type="number" value="{{ old('smtp_port', $email['smtp_port']) }}" min="1" max="65535" required>
                </label>
                <label for="smtp_encryption">Encryption
                    <select id="smtp_encryption" name="smtp_encryption" required>
                        <option value="starttls" @selected(old('smtp_encryption', $email['smtp_encryption']) === 'starttls')>STARTTLS</option>
                        <option value="ssl" @selected(old('smtp_encryption', $email['smtp_encryption']) === 'ssl')>SSL / SMTPS</option>
                    </select>
                </label>
                <label for="smtp_username">SMTP username
                    <input id="smtp_username" name="smtp_username" type="text" value="{{ old('smtp_username', $email['smtp_username']) }}" autocomplete="username" required>
                </label>
                <label for="smtp_password">SMTP app password
                    <input id="smtp_password" name="smtp_password" type="password" value="" autocomplete="new-password" placeholder="{{ $email['password_configured'] ? 'Saved — leave blank to keep it' : 'Enter app password' }}">
                </label>
            </div>
            <p class="settings-hint">For Gmail, use smtp.gmail.com, port 587, STARTTLS, and an app password. Paste the app password without spaces. Saved passwords are encrypted with APP_KEY and never displayed again.</p>
            <div class="form-actions">
                <button class="primary-button" type="submit">Save email settings</button>
            </div>
        </div>
    </form>

    <form class="settings-test-form" action="{{ route('admin.settings.email.test') }}" method="POST">
        @csrf
        <button class="outline-button" type="submit">Send test email to store inbox</button>
    </form>
</section>

<section class="settings-panel" aria-labelledby="pesapal-settings-heading">
    <div class="settings-panel-heading">
        <div>
            <p class="eyebrow">Payment provider</p>
            <h2 id="pesapal-settings-heading">Pesapal API 3.0</h2>
        </div>
        <span class="status-pill {{ $pesapalConfigured ? 'status-live' : 'status-draft' }}">
            {{ $pesapalConfigured ? 'Credentials saved' : 'Not configured' }}
        </span>
    </div>
    <p class="settings-intro">Configure the shop’s Pesapal API 3.0 merchant credentials and register this shop’s IPN. The connection test checks authentication only; it does not create a transaction.</p>

    <form class="admin-product-form settings-form" action="{{ route('admin.settings.pesapal.update') }}" method="POST" autocomplete="off">
        @csrf
        @method('PUT')
        <div class="form-section">
            <h3>Merchant credentials</h3>
            <div class="form-grid form-grid-three">
                <label for="environment">Environment
                    <select id="environment" name="environment" required>
                        <option value="sandbox" @selected(old('environment', $pesapal['environment']) === 'sandbox')>Sandbox / test</option>
                        <option value="production" @selected(old('environment', $pesapal['environment']) === 'production')>Production</option>
                    </select>
                </label>
                <label for="consumer_key">Consumer key
                    <input id="consumer_key" name="consumer_key" type="password" value="" autocomplete="new-password" placeholder="{{ $pesapal['consumer_key_configured'] ? 'Saved — leave blank to keep it' : 'Enter merchant consumer key' }}">
                </label>
                <label for="consumer_secret">Consumer secret
                    <input id="consumer_secret" name="consumer_secret" type="password" value="" autocomplete="new-password" placeholder="{{ $pesapal['consumer_secret_configured'] ? 'Saved — leave blank to keep it' : 'Enter merchant consumer secret' }}">
                </label>
                <label for="notification_id">Notification ID (IPN)
                    <input id="notification_id" name="notification_id" type="text" value="{{ old('notification_id', $pesapal['notification_id'] ?? '') }}" maxlength="36" autocomplete="off" placeholder="Register the shop IPN or enter an existing ID">
                </label>
                <label for="current_password">Confirm your admin password
                    <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                </label>
            </div>
            <p class="settings-hint">IPN URL for this shop: <code>{{ $pesapal['notification_url'] }}</code>. Register it with Pesapal as a GET notification for this merchant and environment. Production IPN registration requires APP_URL to use the shop’s public HTTPS address. Credentials are encrypted at rest; leave both key fields blank to keep saved credentials.</p>
            @if ($pesapal['notification_id'])
                <p class="settings-hint">Saved notification ID: <code>{{ $pesapal['notification_id'] }}</code></p>
            @endif
            <div class="form-actions">
                <button class="primary-button" type="submit">Save Pesapal settings</button>
                <button class="outline-button" type="submit" name="register_ipn" value="1">Save and register notification URL</button>
            </div>
        </div>
    </form>

    <form class="settings-test-form" action="{{ route('admin.settings.pesapal.test') }}" method="POST" autocomplete="off">
        @csrf
        <button class="outline-button" type="submit">Test Pesapal connection</button>
    </form>
    <p class="settings-warning">Paid checkout becomes available only when merchant credentials, a registered IPN, and confirmed delivery areas, fees, and terms are configured.</p>
</section>

<section class="settings-panel" aria-labelledby="delivery-settings-heading">
    <div class="settings-panel-heading">
        <div>
            <p class="eyebrow">Checkout requirements</p>
            <h2 id="delivery-settings-heading">Delivery areas and fees</h2>
        </div>
        <span class="status-pill {{ $delivery['configured'] ? 'status-live' : 'status-draft' }}">
            {{ $delivery['configured'] ? 'Delivery policy configured' : 'Checkout disabled' }}
        </span>
    </div>
    <p class="settings-intro">Set the areas you serve and the fee per currency. There are no assumed delivery prices. Add one line per area and currency in the format shown below.</p>
    <form class="admin-product-form settings-form" action="{{ route('admin.settings.delivery.update') }}" method="POST">
        @csrf
        @method('PUT')
        <div class="form-section">
            <label for="delivery_zones">Delivery areas and fees
                <textarea id="delivery_zones" name="delivery_zones" rows="6" maxlength="6000" placeholder="Kampala | UG | UGX | 10000.00&#10;Kampala | UG | USD | 5.00">{{ old('delivery_zones', $delivery['zones']) }}</textarea>
            </label>
            <p class="settings-hint">Format: Area name | ISO 3166-1 alpha-2 country code | ISO 4217 currency code | fee. A customer can check out only when their order currency has a matching delivery option.</p>
            <label for="fulfillment_terms">Fulfilment and refund terms
                <textarea id="fulfillment_terms" name="fulfillment_terms" rows="5" maxlength="5000" placeholder="Enter confirmed delivery/pickup timing, contact instructions, and cancellation/refund terms.">{{ old('fulfillment_terms', $delivery['terms']) }}</textarea>
            </label>
            <p class="settings-hint">Checkout remains disabled until at least one valid delivery area and these terms are saved.</p>
            <div class="form-actions">
                <button class="primary-button" type="submit">Save delivery settings</button>
            </div>
        </div>
    </form>
</section>

<aside class="settings-key-note">
    <strong>Protect the application key.</strong>
    <span>Saved credentials depend on Laravel's APP_KEY. Back it up securely and do not change it after saving settings unless you plan to enter the credentials again.</span>
</aside>
@endsection
