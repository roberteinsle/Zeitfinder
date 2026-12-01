<?php

namespace App\Modules\Notifications\Mail;

use App\Modules\Polls\Models\Poll;
use App\Modules\Polls\Support\PollResults;
use App\Support\DisplayTime;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Result of a closed poll: the option with the most votes (with calendar buttons), or all
 * options with the same top score on a tie, plus a short overview.
 */
class PollResultsMail extends Mailable
{
    /**
     * @param  array{google: string, outlook: string, office365: string}|null  $calendar  links for the winner (null on a tie)
     */
    public function __construct(
        public Poll $poll,
        public PollResults $results,
        public string $pollUrl,
        public bool $forOrganizer = false,
        public ?string $manageUrl = null,
        public ?array $calendar = null,
        public ?string $icsUrl = null,
        public ?string $ics = null,
    ) {}

    public function envelope(): Envelope
    {
        $winner = $this->results->winner();

        return new Envelope(subject: match (true) {
            $winner !== null => __('Ergebnis: :title am :date', ['title' => $this->poll->title, 'date' => DisplayTime::weekday($winner->starts_at).', '.DisplayTime::date($winner->starts_at)]),
            $this->results->hasTie() => __('Gleichstand bei: :title', ['title' => $this->poll->title]),
            default => __('Abstimmung beendet: :title', ['title' => $this->poll->title]),
        });
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.poll-results');
    }

    /**
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        if ($this->ics === null) {
            return [];
        }

        return [Attachment::fromData(fn () => (string) $this->ics, 'termin.ics')->withMime('text/calendar')];
    }
}
