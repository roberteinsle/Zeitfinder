<?php

use App\Enums\RegistrationMode;
use App\Models\User;
use App\Modules\Notifications\Mail\FinalDateMail;
use App\Modules\Notifications\Mail\NewVoteMail;
use App\Modules\Notifications\Mail\VoteReceiptMail;
use App\Modules\Polls\Actions\SubmitVote;
use App\Modules\Polls\Models\Participant;
use App\Modules\Polls\Models\Poll;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    Mail::fake();
    registrationMode(RegistrationMode::Open);
});

/**
 * @return array<int, string>
 */
function answersWithoutEmail(Poll $poll, array $values): array
{
    $answers = [];
    foreach ($poll->options as $i => $option) {
        $answers[$option->id] = $values[$i] ?? 'no';
    }

    return $answers;
}

function manageWithoutEmail(Poll $poll, string $token): void
{
    $response = test()->get("/u/{$poll->public_id}/verwalten/{$token}")->assertRedirect("/u/{$poll->public_id}/verwalten");
    carryCookies($response, 'zf_manage');
}

// --- Setting -------------------------------------------------------------------------------

it('requires an email address by default', function () {
    [$poll] = createPoll();

    expect($poll->refresh()->require_email)->toBeTrue();

    $this->post('/neu', [
        'title' => 'Ohne Feld',
        'organizer_name' => 'Erika Mustermann',
        'organizer_email' => 'erika@example.com',
        'options' => [['date' => '2030-12-01', 'start' => '', 'end' => '']],
    ])->assertRedirect();

    expect(Poll::query()->where('title', 'Ohne Feld')->sole()->require_email)->toBeTrue();
});

it('lets the organizer allow voting without email when creating a poll', function () {
    $this->get('/neu')->assertOk()->assertSee('E-Mail-Adresse zum Abstimmen verlangen');

    $this->post('/neu', [
        'title' => 'Feuerwehrfest',
        'organizer_name' => 'Erika Mustermann',
        'organizer_email' => 'erika@example.com',
        'require_email' => '0',
        'options' => [['date' => '2030-12-01', 'start' => '', 'end' => '']],
    ])->assertRedirect();

    expect(Poll::query()->sole()->require_email)->toBeFalse();
});

it('does not let participants or other users change the setting', function () {
    [$poll] = createPoll();

    $this->put("/u/{$poll->public_id}/verwalten", ['title' => 'Teamessen', 'require_email' => '0'])->assertForbidden();
    $this->actingAs(User::factory()->create())
        ->put("/u/{$poll->public_id}/verwalten", ['title' => 'Teamessen', 'require_email' => '0'])->assertForbidden();

    expect($poll->refresh()->require_email)->toBeTrue();
});

it('lets the organizer change the setting later', function () {
    [$poll, $token] = createPoll();
    manageWithoutEmail($poll, $token);
    $this->get("/u/{$poll->public_id}/verwalten")->assertSee('E-Mail-Adresse zum Abstimmen verlangen');

    $this->put("/u/{$poll->public_id}/verwalten", ['title' => 'Teamessen', 'require_email' => '0'])->assertRedirect();
    expect($poll->refresh()->require_email)->toBeFalse();

    $this->put("/u/{$poll->public_id}/verwalten", ['title' => 'Teamessen', 'require_email' => '1'])->assertRedirect();
    expect($poll->refresh()->require_email)->toBeTrue();
});

// --- Voting --------------------------------------------------------------------------------

it('still rejects votes without email when the poll requires one', function () {
    [$poll] = createPoll();

    $this->get("/u/{$poll->public_id}")->assertDontSee('Deine E-Mail (freiwillig)');
    $this->post("/u/{$poll->public_id}/antwort", ['name' => 'Max', 'email' => ''])->assertSessionHasErrors('email');

    expect(Participant::query()->count())->toBe(0);
});

it('refuses a missing address in the action too when the poll requires one', function () {
    [$poll] = createPoll();

    expect(fn () => app(SubmitVote::class)->create($poll, 'Max', null, []))
        ->toThrow(ValidationException::class);
});

it('accepts a vote without email, sends no mail and shows the edit link once', function () {
    [$poll] = createPoll(['require_email' => false]);

    $this->get("/u/{$poll->public_id}")->assertOk()->assertSee('Deine E-Mail (freiwillig)');

    $response = $this->post("/u/{$poll->public_id}/antwort", [
        'name' => 'Max Mustermann',
        'email' => '',
        'answers' => answersWithoutEmail($poll, ['yes', 'maybe', 'no']),
    ]);

    $response->assertRedirect("/u/{$poll->public_id}#aenderungslink")->assertCookie('zf_votes')->assertSessionHas('edit_url');
    $participant = Participant::query()->sole();
    expect($participant->email)->toBeNull()
        ->and($participant->user_id)->toBeNull()
        ->and($participant->votes()->count())->toBe(3);
    Mail::assertNotSent(VoteReceiptMail::class);

    $editUrl = session('edit_url');
    expect($editUrl)->toMatch('#/u/'.$poll->public_id.'/antwort/[0-9a-f]{64}$#');

    // The link is shown on the page right after voting ...
    carryCookies($response, 'zf_votes');
    $this->withSession(['edit_url' => $editUrl])->get("/u/{$poll->public_id}")
        ->assertSee('Speichere deinen Link zum Ändern')->assertSee($editUrl, false);

    // ... and opens the vote in another browser.
    $this->flushSession();
    $this->defaultCookies = [];
    $other = $this->get(parse_url($editUrl, PHP_URL_PATH))->assertRedirect("/u/{$poll->public_id}");
    expect($other->getCookie('zf_votes'))->not->toBeNull();
});

it('lets a participant without email change the answer in the same browser', function () {
    [$poll] = createPoll(['require_email' => false]);
    $response = $this->post("/u/{$poll->public_id}/antwort", ['name' => 'Max', 'answers' => answersWithoutEmail($poll, ['yes', 'yes', 'yes'])]);
    carryCookies($response, 'zf_votes');

    $this->get("/u/{$poll->public_id}")->assertSee('Deine Antwort ändern')
        ->assertSee('Du hast ohne E-Mail-Adresse abgestimmt');

    $this->put("/u/{$poll->public_id}/antwort", ['name' => 'Max M.', 'answers' => answersWithoutEmail($poll, ['no', 'no', 'no'])])
        ->assertRedirect("/u/{$poll->public_id}#ergebnis");

    $participant = Participant::query()->sole();
    expect($participant->name)->toBe('Max M.')
        ->and($participant->votes()->pluck('answer')->map->value->unique()->values()->all())->toBe(['no']);
});

it('cannot change a vote without email from another browser without the link', function () {
    [$poll] = createPoll(['require_email' => false]);
    $this->post("/u/{$poll->public_id}/antwort", ['name' => 'Max', 'answers' => answersWithoutEmail($poll, ['yes'])]);

    // Cookies are not carried over: this is another browser.
    $this->get("/u/{$poll->public_id}")->assertSee('Wann kannst du?');
    $this->put("/u/{$poll->public_id}/antwort", ['name' => 'Max', 'answers' => []])->assertForbidden();
});

it('keeps all mails for participants who enter an address in an optional poll', function () {
    [$poll] = createPoll(['require_email' => false]);

    $this->post("/u/{$poll->public_id}/antwort", ['name' => 'Lisa', 'email' => ' Lisa@Example.com', 'answers' => []])
        ->assertRedirect("/u/{$poll->public_id}#ergebnis")->assertSessionMissing('edit_url');

    expect(Participant::query()->sole()->email)->toBe('lisa@example.com');
    Mail::assertSent(VoteReceiptMail::class, fn (VoteReceiptMail $mail) => $mail->hasTo('lisa@example.com') && ! $mail->duplicate);
});

it('keeps the duplicate check for addresses in an optional poll', function () {
    [$poll] = createPoll(['require_email' => false]);
    $this->post("/u/{$poll->public_id}/antwort", ['name' => 'Lisa', 'email' => 'lisa@example.com']);

    $this->post("/u/{$poll->public_id}/antwort", ['name' => 'Andere', 'email' => 'LISA@example.com'])->assertSessionHasErrors('email');

    expect(Participant::query()->count())->toBe(1);
    Mail::assertSent(VoteReceiptMail::class, fn (VoteReceiptMail $mail) => $mail->duplicate && $mail->hasTo('lisa@example.com'));
});

it('rejects an invalid optional address', function () {
    [$poll] = createPoll(['require_email' => false]);

    $this->post("/u/{$poll->public_id}/antwort", ['name' => 'Max', 'email' => 'kein-mail'])->assertSessionHasErrors('email');

    expect(Participant::query()->count())->toBe(0);
});

it('accepts several votes without email under different names', function () {
    [$poll] = createPoll(['require_email' => false]);

    $this->post("/u/{$poll->public_id}/antwort", ['name' => 'Max'])->assertSessionHasNoErrors();
    $this->post("/u/{$poll->public_id}/antwort", ['name' => 'Lisa'])->assertSessionHasNoErrors();

    expect(Participant::query()->whereNull('email')->count())->toBe(2);
});

it('refuses a vote without email under a name that already voted', function (string $name) {
    [$poll] = createPoll(['require_email' => false]);
    $this->post("/u/{$poll->public_id}/antwort", ['name' => 'Max Mustermann']);

    // Another browser, same name (case and surrounding spaces ignored).
    $this->post("/u/{$poll->public_id}/antwort", ['name' => $name])->assertSessionHasErrors('name');

    expect(Participant::query()->count())->toBe(1);
    Mail::assertNotSent(VoteReceiptMail::class);
})->with(['Max Mustermann', ' max mustermann ', 'MAX MUSTERMANN']);

it('lets signed-in users vote with their account address in an optional poll', function () {
    [$poll] = createPoll(['require_email' => false]);
    $user = User::factory()->create(['email' => 'konto@example.com']);

    $this->actingAs($user)->post("/u/{$poll->public_id}/antwort", ['name' => 'Konto', 'email' => ''])->assertSessionHasNoErrors();

    $participant = Participant::query()->sole();
    expect($participant->email)->toBe('konto@example.com')->and($participant->user_id)->toBe($user->id);
});

it('does not show anything about addresses to others', function () {
    [$poll, $token] = createPoll(['require_email' => false]);
    $this->post("/u/{$poll->public_id}/antwort", ['name' => 'Lisa', 'email' => 'lisa@example.com']);
    $this->post("/u/{$poll->public_id}/antwort", ['name' => 'Max']);

    manageWithoutEmail($poll, $token);
    $this->get("/u/{$poll->public_id}/verwalten")->assertSee('Lisa')->assertSee('Max')->assertDontSee('lisa@example.com');
});

// --- Notifications -------------------------------------------------------------------------

it('notifies the organizer about votes without email', function () {
    [$poll] = createPoll(['require_email' => false, 'notify_on_vote' => true]);

    $this->post("/u/{$poll->public_id}/antwort", ['name' => 'Max']);

    Mail::assertSent(NewVoteMail::class, fn (NewVoteMail $mail) => $mail->hasTo('erika@example.com'));
    Mail::assertNotSent(VoteReceiptMail::class);
});

it('mails the final date only to participants with an address', function () {
    [$poll, $token] = createPoll(['require_email' => false]);
    app(SubmitVote::class)->create($poll, 'Lisa', 'lisa@example.com', []);
    app(SubmitVote::class)->create($poll, 'Max', null, []);
    app(SubmitVote::class)->create($poll, 'Paul', null, []);
    manageWithoutEmail($poll, $token);
    Mail::fake();

    $this->post("/u/{$poll->public_id}/festlegen", ['option_id' => $poll->options->first()->id])
        ->assertRedirect()->assertSessionHas('status', fn (string $status) => str_contains($status, 'Teilnehmende mit E-Mail-Adresse'));

    Mail::assertSent(FinalDateMail::class, fn (FinalDateMail $mail) => $mail->hasTo('lisa@example.com'));
    Mail::assertSent(FinalDateMail::class, fn (FinalDateMail $mail) => $mail->hasTo('erika@example.com'));
    Mail::assertSent(FinalDateMail::class, 2);

    // Everybody still sees the date and the calendar download on the poll page.
    $this->get("/u/{$poll->public_id}")->assertSee('Der Termin steht fest')->assertSee('In den Kalender');
});

// --- Privacy notice ------------------------------------------------------------------------

it('explains optional addresses in the privacy notice', function () {
    $this->get('/datenschutz')->assertOk()->assertSee('beim Abstimmen freiwillig');
});
