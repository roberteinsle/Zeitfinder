<?php

namespace App\Modules\Accounts\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvitationReceivedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $firstName, public ?string $hostName) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Deine Anfrage bei :app ist da', ['app' => config('app.name')]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.invitation-received');
    }
}
