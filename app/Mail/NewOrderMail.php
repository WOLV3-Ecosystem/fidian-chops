<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class NewOrderMail extends Mailable
{
    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "New paid order {$this->order->reference} - {$this->order->branch->short_name}");
    }

    public function content(): Content
    {
        return new Content(text: 'emails.new-order');
    }
}
