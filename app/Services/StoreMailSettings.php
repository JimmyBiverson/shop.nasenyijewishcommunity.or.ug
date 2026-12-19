<?php

namespace App\Services;

use App\Mail\CustomerRegistered;
use App\Mail\CustomerWelcome;
use App\Mail\OrderPaid;
use App\Mail\OrderPlaced;
use App\Mail\StoreTestMail;
use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\Mail\Factory as MailFactory;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class StoreMailSettings
{
    public function __construct(
        private StoreSettings $settings,
        private MailFactory $mailFactory,
    ) {}

    public function isConfigured(): bool
    {
        $values = $this->settings->all();

        return filled($values['email.admin_address'] ?? null)
            && filled($values['email.from_address'] ?? null)
            && filled($values['email.from_name'] ?? null)
            && filled($values['email.smtp_host'] ?? null)
            && filled($values['email.smtp_port'] ?? null)
            && filled($values['email.smtp_username'] ?? null)
            && filled($values['email.smtp_password'] ?? null)
            && filled($values['email.smtp_encryption'] ?? null);
    }

    public function sendRegistrationNotifications(User $user): bool
    {
        if (! $this->configure()) {
            return false;
        }

        $adminAddress = $this->settings->all()['email.admin_address'];

        try {
            Mail::to($adminAddress)->send(new CustomerRegistered($user));
            Mail::to($user->email)->send(new CustomerWelcome($user));
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return false;
        }

        return true;
    }

    public function sendOrderPlaced(Order $order): bool
    {
        if (! $this->configure()) {
            return false;
        }

        $values = $this->settings->all();
        $order->loadMissing(['user', 'items']);

        try {
            Mail::to($values['email.admin_address'])->send(new OrderPlaced($order));
            Mail::to($order->user->email)->send(new OrderPlaced($order));
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return false;
        }

        return true;
    }

    public function sendOrderPaid(Order $order): bool
    {
        if (! $this->configure()) {
            return false;
        }

        $values = $this->settings->all();
        $order->loadMissing(['user', 'items']);

        try {
            Mail::to($values['email.admin_address'])->send(new OrderPaid($order));
            Mail::to($order->user->email)->send(new OrderPaid($order));
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return false;
        }

        return true;
    }

    public function sendTestEmail(): void
    {
        if (! $this->configure()) {
            throw new \LogicException('Complete the SMTP settings before sending a test email.');
        }

        $values = $this->settings->all();
        Mail::to($values['email.admin_address'])->send(new StoreTestMail(config('app.name')));
    }

    private function configure(): bool
    {
        $values = $this->settings->all();

        if (! $this->isConfigured()) {
            return false;
        }

        $mailer = config('mail.mailers.smtp');
        $mailer['transport'] = 'smtp';
        $mailer['scheme'] = $values['email.smtp_encryption'] === 'ssl' ? 'smtps' : 'smtp';
        $mailer['url'] = null;
        $mailer['host'] = $values['email.smtp_host'];
        $mailer['port'] = (int) $values['email.smtp_port'];
        $mailer['username'] = $values['email.smtp_username'];
        $mailer['password'] = $values['email.smtp_password'];
        $mailer['timeout'] = 10;

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp' => $mailer,
            'mail.from.address' => $values['email.from_address'],
            'mail.from.name' => $values['email.from_name'],
        ]);

        if ($this->mailFactory instanceof MailManager) {
            $this->mailFactory->purge();
        }

        return true;
    }
}
