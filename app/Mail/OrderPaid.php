<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderPaid extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Payment confirmed: Nasenyi order '.$this->order->reference,
            replyTo: [new Address($this->order->user->email, $this->order->user->name)],
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.orders.paid',
            with: ['order' => $this->order],
        );
    }
}
