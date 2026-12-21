<?php

namespace App\Mail;

use App\Models\Workspace;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// Aviso ao dono: o Stripe não conseguiu cobrar a assinatura
class PaymentFailedMail extends Mailable
{
    public function __construct(public Workspace $workspace, public string $planName, public string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Não conseguimos cobrar o plano {$this->planName} do estúdio {$this->workspace->name}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.payment-failed');
    }
}
