<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StoreTestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $storeName) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Nasenyi store email settings test',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.store-test',
            with: ['storeName' => $this->storeName],
        );
    }
}
