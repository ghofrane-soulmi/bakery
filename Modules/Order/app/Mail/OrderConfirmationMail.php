<?php

namespace Modules\Order\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;
use Modules\Content\Services\SettingService;
use Modules\Order\Models\Order;

class OrderConfirmationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Votre commande {$this->order->number} est enregistrée");
    }

    public function content(): Content
    {
        $this->order->loadMissing(['customer', 'items.product']);

        return new Content(
            markdown: 'order::mail.order-confirmation',
            with: [
                'order' => $this->order,
                'url' => URL::signedRoute('order.orders.confirmation', $this->order),
                'contact' => app(SettingService::class)->get('contact', []),
            ],
        );
    }
}
