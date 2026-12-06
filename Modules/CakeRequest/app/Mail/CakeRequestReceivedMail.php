<?php

namespace Modules\CakeRequest\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\CakeRequest\Models\CakeRequest;

class CakeRequestReceivedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public CakeRequest $cakeRequest) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Nous avons bien reçu votre demande de gâteau');
    }

    public function content(): Content
    {
        return new Content(markdown: 'cake-request::mail.received', with: ['request' => $this->cakeRequest->loadMissing('customer')]);
    }
}
