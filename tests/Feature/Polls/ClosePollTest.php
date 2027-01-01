<?php

use App\Enums\RegistrationMode;
use App\Modules\Notifications\Mail\FinalDateMail;
use App\Modules\Notifications\Mail\PollClosedMail;
use App\Modules\Notifications\Mail\PollResultsMail;
use App\Modules\Polls\Actions\SubmitVote;
use App\Modules\Polls\Enums\PollStatus;
use App\Modules\Polls\Exceptions\PollClosedException;
use App\Modules\Polls\Models\Poll;
use App\Support\DisplayTime;
use App\Support\Heartbeat;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    registrationMode(RegistrationMode::Open);
    $this->travelTo('2030-04-01 10:00:00');
});

function manageClosing(Poll $poll, string $token): void
{
    $response = test()->get("/u/{$poll->public_id}/verwalten/{$token}")->assertRedirect("/u/{$poll->public_id}/verwalten");
    carryCookies($response, 'zf_manage');
}

/**
 * Max and Lisa like the first option best, Paul (no address) the last one.
 */
function pollWithVotes(array $overrides = []): array
{
    [$poll, $token] = createPoll(['require_email' => false, ...$overrides]);
    [$first, $second, $third] = $poll->options->all();
    app(SubmitVote::class)->create($poll, 'Max', 'max@example.com', [$first->id => 'yes', $second->id => 'maybe']);
    app(SubmitVote::class)->create($poll, 'Lisa', 'lisa@example.com', [$first->id => 'yes', $third->id => 'yes']);
    app(SubmitVote::class)->create($poll, 'Paul', null, [$third->id => 'maybe']);

    return [$poll->refresh(), $token];
}

// --- Closing by hand -----------------------------------------------------------------------

it('closes a poll by hand and mails the result to everybody with an address', function () {
    [$poll, $token] = pollWithVotes();
    manageClosing($poll, $token);
    Mail::fake();

    $this->post("/u/{$poll->public_id}/schliessen")->assertRedirect("/u/{$poll->public_id}/verwalten")
        ->assertSessionHas('status', fn (string $status) => str_contains($status, 'Abstimmung ist beendet'));

    $poll->refresh();
    expect($poll->status)->toBe(PollStatus::Closed)
        ->and($poll->closed_at)->not->toBeNull()
        ->and($poll->results_mailed_at)->not->toBeNull()
        ->and($poll->final_option_id)->toBeNull();

    $winner = $poll->options->first();
    foreach (['max@example.com', 'lisa@example.com', 'erika@example.com'] as $email) {
        Mail::assertSent(PollResultsMail::class, fn (PollResultsMail $mail) => $mail->hasTo($email)
            && $mail->results->winner()?->id === $winner->id
            && $mail->ics !== null && str_contains($mail->ics, 'SUMMARY:Teamessen'));
    }
    Mail::assertSent(PollResultsMail::class, 3);
    Mail::assertSent(PollResultsMail::class, fn (PollResultsMail $mail) => $mail->hasTo('erika@example.com') && $mail->forOrganizer);
    Mail::assertNotSent(PollClosedMail::class);
});

it('refuses votes after closing and shows the result on the poll page', function () {
    [$poll, $token] = pollWithVotes();
    manageClosing($poll, $token);
    $this->post("/u/{$poll->public_id}/schliessen");

    expect(fn () => app(SubmitVote::class)->create($poll->refresh(), 'Anna', 'anna@example.com', []))
        ->toThrow(PollClosedException::class);

    $this->get("/u/{$poll->public_id}")->assertOk()
        ->assertSee('Die Abstimmung ist beendet')
        ->assertSee('Die meisten Stimmen hat:')
        ->assertDontSee('Wann kannst du?');
    $this->get("/u/{$poll->public_id}/termin.ics")->assertOk()->assertSee('DTSTART:20300501T160000Z');
});

it('forbids closing without management rights', function () {
    [$poll] = pollWithVotes();

    $this->post("/u/{$poll->public_id}/schliessen")->assertForbidden();
    expect($poll->refresh()->status)->toBe(PollStatus::Open);
    Mail::assertNotSent(PollResultsMail::class);
});

it('does not mail twice when closing again', function () {
    [$poll, $token] = pollWithVotes();
    manageClosing($poll, $token);
    $this->post("/u/{$poll->public_id}/schliessen");
    Mail::fake();

    $this->post("/u/{$poll->public_id}/schliessen")
        ->assertSessionHas('status', 'Die Abstimmung ist bereits beendet.');
    Mail::assertNothingSent();
});

it('can still fix the final date after closing', function () {
    [$poll, $token] = pollWithVotes();
    manageClosing($poll, $token);
    $this->post("/u/{$poll->public_id}/schliessen");
    $this->get("/u/{$poll->public_id}/verwalten")->assertOk()->assertSee('Die Abstimmung ist beendet.')->assertSee('Finalen Termin festlegen');

    $this->post("/u/{$poll->public_id}/festlegen", ['option_id' => $poll->options->last()->id])->assertRedirect();

    expect($poll->refresh()->status)->toBe(PollStatus::Finalized);
    Mail::assertSent(FinalDateMail::class);
});

it('shows a tie with all best options and without calendar buttons', function () {
    [$poll, $token] = createPoll();
    [$first, , $third] = $poll->options->all();
    app(SubmitVote::class)->create($poll, 'Max', 'max@example.com', [$first->id => 'yes']);
    app(SubmitVote::class)->create($poll, 'Lisa', 'lisa@example.com', [$third->id => 'yes']);
    manageClosing($poll, $token);
    Mail::fake();

    $this->post("/u/{$poll->public_id}/schliessen");

    Mail::assertSent(PollResultsMail::class, function (PollResultsMail $mail) use ($first, $third) {
        $html = $mail->render();

        return $mail->results->winner() === null
            && array_map(fn ($o) => $o->id, $mail->results->bestOptions()) === [$first->id, $third->id]
            && $mail->calendar === null && $mail->attachments() === []
            && substr_count($html, 'Gleichstand') >= 2
            && ! str_contains($html, 'calendar.google.com');
    });
    $this->get("/u/{$poll->public_id}")->assertSee('Gleichstand');
    $this->get("/u/{$poll->public_id}/termin.ics")->assertNotFound();
});

it('renders the results mail with the winner and calendar buttons', function () {
    [$poll, $token] = pollWithVotes();
    manageClosing($poll, $token);
    Mail::fake();
    $this->post("/u/{$poll->public_id}/schliessen");

    Mail::assertSent(PollResultsMail::class, function (PollResultsMail $mail) use ($poll) {
        if (! $mail->hasTo('max@example.com')) {
            return false;
        }
        $html = $mail->render();

        expect($html)->toContain('Gewinner-Termin')
            ->toContain('Mittwoch, 1. Mai 2030')
            ->toContain('18:00 – 20:00')
            ->toContain('https://calendar.google.com/calendar/render?action=TEMPLATE')
            ->toContain('https://outlook.live.com/calendar/0/action/compose')
            ->toContain('https://outlook.office.com/calendar/0/action/compose')
            ->toContain(e(route('polls.calendar', $poll)))
            ->toContain('So wurde abgestimmt')
            ->not->toContain('max@example.com')
            ->not->toContain('lisa@example.com')
            ->and($mail->envelope()->subject)->toBe('Ergebnis: Teamessen am Mi, 1. Mai')
            ->and($mail->attachments())->toHaveCount(1);

        return true;
    });
});

it('mails "no result" when nobody can make it', function () {
    [$poll, $token] = createPoll();
    app(SubmitVote::class)->create($poll, 'Max', 'max@example.com', []);
    manageClosing($poll, $token);
    Mail::fake();

    $this->post("/u/{$poll->public_id}/schliessen");

    Mail::assertSent(PollResultsMail::class, fn (PollResultsMail $mail) => $mail->results->bestOptions() === []
        && str_contains($mail->render(), 'Für keinen gab es eine Zusage'));
});

// --- Deadline ------------------------------------------------------------------------------

it('stores the deadline from the create form in UTC', function () {
    $this->post('/neu', [
        'title' => 'Sommerfest',
        'organizer_name' => 'Erika Mustermann',
        'organizer_email' => 'erika@example.com',
        'closes_at' => '2030-04-10T18:30',
        'options' => [['date' => '2030-05-01', 'start' => '18:00', 'end' => '20:00']],
    ])->assertRedirect();

    $poll = Poll::query()->where('title', 'Sommerfest')->firstOrFail();
    expect($poll->closes_at?->utc()->format('Y-m-d H:i'))->toBe('2030-04-10 16:30');
});

it('rejects deadlines in the past or in a wrong format', function (string $value) {
    $this->post('/neu', [
        'title' => 'Sommerfest',
        'organizer_name' => 'Erika Mustermann',
        'organizer_email' => 'erika@example.com',
        'closes_at' => $value,
        'options' => [['date' => '2030-05-01']],
    ])->assertSessionHasErrors('closes_at');

    expect(Poll::query()->count())->toBe(0);
})->with(['2030-03-31T12:00', '2030-04-01T11:59', '10.04.2030 18:30', "' OR '1'='1", '2130-01-01T10:00']);

it('creates polls without a deadline as before', function () {
    [$poll] = createPoll();

    expect($poll->closes_at)->toBeNull()->and($poll->isOpen())->toBeTrue();
});

it('refuses votes from the deadline on, even before the poll is marked as closed', function () {
    [$poll] = createPoll(['closes_at' => '2030-04-01T13:00']);
    $this->get("/u/{$poll->public_id}")->assertSee('Abstimmung offen bis '.DisplayTime::dateTime($poll->closes_at));

    $this->travelTo('2030-04-01 11:00:00');

    expect($poll->refresh()->status)->toBe(PollStatus::Open)
        ->and($poll->isOpen())->toBeFalse()
        ->and($poll->isClosed())->toBeTrue();
    expect(fn () => app(SubmitVote::class)->create($poll, 'Anna', 'anna@example.com', []))->toThrow(PollClosedException::class);
    $this->get("/u/{$poll->public_id}")->assertSee('Die Abstimmung ist beendet')->assertDontSee('Wann kannst du?');
});

it('closes at the deadline, warns the organizer and mails the result after the delay', function () {
    config(['zeitfinder.results_mail_delay_minutes' => 60]);
    [$poll] = pollWithVotes(['closes_at' => '2030-04-02T12:00']);
    Mail::fake();

    $this->travelTo('2030-04-02 09:59:00');
    app(Heartbeat::class)->run();
    expect($poll->refresh()->status)->toBe(PollStatus::Open);

    $this->travelTo('2030-04-02 10:00:30');
    app(Heartbeat::class)->run();

    $poll->refresh();
    expect($poll->status)->toBe(PollStatus::Closed)
        ->and($poll->closed_at?->utc()->format('Y-m-d H:i'))->toBe('2030-04-02 10:00')
        ->and($poll->results_mail_due_at?->utc()->format('Y-m-d H:i'))->toBe('2030-04-02 11:00')
        ->and($poll->results_mailed_at)->toBeNull();
    Mail::assertSent(PollClosedMail::class, fn (PollClosedMail $mail) => $mail->hasTo('erika@example.com')
        && $mail->mailDueAt->utc()->format('Y-m-d H:i') === '2030-04-02 11:00'
        && str_contains($mail->render(), DisplayTime::dateTime($mail->mailDueAt)));
    Mail::assertSent(PollClosedMail::class, 1);
    Mail::assertNotSent(PollResultsMail::class);

    $this->travelTo('2030-04-02 10:59:00');
    app(Heartbeat::class)->run();
    Mail::assertNotSent(PollResultsMail::class);

    $this->travelTo('2030-04-02 11:00:00');
    app(Heartbeat::class)->run();
    app(Heartbeat::class)->run();

    Mail::assertSent(PollResultsMail::class, 3);
    Mail::assertSent(PollClosedMail::class, 1);
    expect($poll->refresh()->results_mailed_at)->not->toBeNull();
});

it('sends the result with the heartbeat at once when the delay is zero', function () {
    config(['zeitfinder.results_mail_delay_minutes' => 0]);
    [$poll] = pollWithVotes(['closes_at' => '2030-04-02T12:00']);
    Mail::fake();

    $this->travelTo('2030-04-02 10:01:00');
    app(Heartbeat::class)->run();
    app(Heartbeat::class)->run();

    Mail::assertSent(PollResultsMail::class, 3);
    Mail::assertNotSent(PollClosedMail::class);
});

it('drops the pending results mail when the organizer fixes the date first', function () {
    [$poll, $token] = pollWithVotes(['closes_at' => '2030-04-02T12:00']);
    $this->travelTo('2030-04-02 10:05:00');
    app(Heartbeat::class)->run();
    manageClosing($poll, $token);
    Mail::fake();

    $this->post("/u/{$poll->public_id}/festlegen", ['option_id' => $poll->options->first()->id])->assertRedirect();
    $this->travelTo('2030-04-02 12:00:00');
    app(Heartbeat::class)->run();

    Mail::assertSent(FinalDateMail::class, 3);
    Mail::assertNotSent(PollResultsMail::class);
});

it('runs the heartbeat from the health check about once a minute', function () {
    [$poll] = createPoll(['closes_at' => '2030-04-01T12:30']);
    $this->travelTo('2030-04-01 10:31:00');

    $this->get('/up')->assertOk();
    expect($poll->refresh()->status)->toBe(PollStatus::Closed);
});

it('removes a passed deadline when reopening and mails again after closing again', function () {
    [$poll, $token] = pollWithVotes(['closes_at' => '2030-04-01T13:00']);
    $this->travelTo('2030-04-01 11:30:00');
    app(Heartbeat::class)->run();
    manageClosing($poll, $token);

    $this->post("/u/{$poll->public_id}/wieder-oeffnen")->assertRedirect();
    $poll->refresh();
    expect($poll->isOpen())->toBeTrue()->and($poll->closes_at)->toBeNull()->and($poll->results_mail_due_at)->toBeNull();

    Mail::fake();
    $this->post("/u/{$poll->public_id}/schliessen");
    Mail::assertSent(PollResultsMail::class, 3);
});

it('lets the organizer change and remove the deadline', function () {
    [$poll, $token] = createPoll(['closes_at' => '2030-04-05T10:00']);
    manageClosing($poll, $token);
    $this->get("/u/{$poll->public_id}/verwalten")->assertSee('value="2030-04-05T10:00"', false);

    $this->put("/u/{$poll->public_id}/verwalten", ['title' => 'Teamessen', 'closes_at' => '2030-04-06T20:00'])->assertSessionHasNoErrors();
    expect($poll->refresh()->closes_at?->utc()->format('Y-m-d H:i'))->toBe('2030-04-06 18:00');

    $this->put("/u/{$poll->public_id}/verwalten", ['title' => 'Teamessen', 'closes_at' => '2030-03-01T20:00'])->assertSessionHasErrors('closes_at');

    $this->put("/u/{$poll->public_id}/verwalten", ['title' => 'Teamessen', 'closes_at' => ''])->assertSessionHasNoErrors();
    expect($poll->refresh()->closes_at)->toBeNull();
});

it('keeps the deadline when the edit form does not send it', function () {
    [$poll, $token] = createPoll(['closes_at' => '2030-04-05T10:00']);
    manageClosing($poll, $token);

    $this->put("/u/{$poll->public_id}/verwalten", ['title' => 'Teamessen 2'])->assertSessionHasNoErrors();
    expect($poll->refresh()->closes_at)->not->toBeNull();
});

// --- Final-date mail ------------------------------------------------------------------------

it('adds calendar buttons to the final-date mail', function () {
    [$poll, $token] = pollWithVotes();
    manageClosing($poll, $token);
    Mail::fake();

    $this->post("/u/{$poll->public_id}/festlegen", ['option_id' => $poll->options->get(1)->id]);

    Mail::assertSent(FinalDateMail::class, function (FinalDateMail $mail) {
        $html = $mail->render();

        return str_contains($html, 'Termin steht fest')
            && str_contains($html, 'calendar.google.com')
            && str_contains($html, 'outlook.live.com')
            && str_contains($html, 'Apple Kalender')
            && str_contains($mail->calendar['google'], 'dates=20300502%2F20300503');
    });
});
