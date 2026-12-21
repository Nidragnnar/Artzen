<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// Aviso de que a pessoa virou responsável por uma comissão ou tarefa
class AssignedMail extends Mailable
{
    /**
     * @param  'commission'|'task'  $kind
     */
    public function __construct(public string $workspace, public string $kind, public string $title, public ?string $actor, public string $url) {}

    public function envelope(): Envelope
    {
        $what = $this->kind === 'commission' ? 'pela comissão' : 'pela tarefa';

        return new Envelope(subject: "Você é responsável $what \"{$this->title}\" ({$this->workspace})");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.assigned');
    }
}
