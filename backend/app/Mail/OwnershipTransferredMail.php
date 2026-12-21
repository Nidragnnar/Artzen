<?php

namespace App\Mail;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// Aviso a quem passou a ser dono do estúdio
class OwnershipTransferredMail extends Mailable
{
    public function __construct(public Workspace $workspace, public User $previous, public string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Você agora é dono do estúdio {$this->workspace->name} no Artzen");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.ownership-transferred');
    }
}
