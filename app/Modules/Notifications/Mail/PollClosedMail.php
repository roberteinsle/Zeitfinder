<?php

namespace App\Modules\Notifications\Mail;

use App\Modules\Polls\Models\Poll;
use App\Modules\Polls\Support\PollResults;
use Carbon\CarbonInterface;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Tells the organizer that the deadline has passed and when the results mail goes out,
 * so they can fix the final date before.
 */
class PollClosedMail extends Mailable
{
    public function __construct(
        public Poll $poll,
        public PollResults $results,
        public string $manageUrl,
        public CarbonInterface $mailDueAt,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Deine Umfrage ist beendet: :title', ['title' => $this->poll->title]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.poll-closed');
    }
}
