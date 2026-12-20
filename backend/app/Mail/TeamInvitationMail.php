<?php

namespace App\Mail;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// Convite para a equipe de um estúdio
class TeamInvitationMail extends Mailable
{
    public function __construct(public Workspace $workspace, public User $inviter, public string $url, public WorkspaceRole $role) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->inviter->name} convidou você para o estúdio {$this->workspace->name} no Artzen");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.team-invitation');
    }
}
