<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CustomerRegistered extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $customer) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'A new customer joined the Nasenyi store',
            replyTo: [new Address($this->customer->email, $this->customer->name)],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.customer-registered',
            with: ['customer' => $this->customer],
        );
    }
}
