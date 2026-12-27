<?php

use App\Models\User;
use App\Modules\Accounts\Mail\MagicLinkMail;
use App\Modules\Accounts\Models\MagicLink;
use App\Modules\Notifications\Mail\FinalDateMail;
use App\Modules\Notifications\Mail\VoteReceiptMail;
use App\Support\MailDelivery;
use Illuminate\Support\Facades\Mail;

/** Uses up the part of the daily limit that is open to all mails, or the whole limit. */
function useUpMailLimit(bool $all = false): void
{
    $delivery = app(MailDelivery::class);
    while ($delivery->claim('test', essential: $all)) {
        // keep going
    }
}

beforeEach(function () {
    Mail::fake();
    config(['zeitfinder.mail_daily_limit' => 10]);
});

it('limits votes per visitor and day with a readable message and keeps the input', function () {
    config(['zeitfinder.votes_per_day' => 2]);
    [$poll] = createPoll();
    $vote = fn (string $name) => $this->from("/u/{$poll->public_id}")
        ->post("/u/{$poll->public_id}/antwort", ['name' => $name, 'email' => mb_strtolower($name).'@example.com']);

    $vote('Max')->assertSessionHasNoErrors();
    $this->app['session']->flush();
    $vote('Anna')->assertSessionHasNoErrors();
    $vote('Jo')->assertRedirect("/u/{$poll->public_id}")->assertSessionHasErrors('poll')->assertSessionHasInput('name', 'Jo');
    expect($poll->participants()->count())->toBe(2);

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7']);
    $vote('Eva')->assertSessionHasNoErrors();

    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
    $this->travel(25)->hours();
    $vote('Jo')->assertSessionHasNoErrors();
    expect($poll->participants()->count())->toBe(4);
});

it('saves the vote but sends no receipt once the limit for these mails is reached', function () {
    [$poll] = createPoll();
    useUpMailLimit();

    $this->post("/u/{$poll->public_id}/antwort", ['name' => 'Max', 'email' => 'max@example.com'])->assertSessionHasNoErrors();

    expect($poll->participants()->count())->toBe(1);
    Mail::assertNotSent(VoteReceiptMail::class);
    $this->assertDatabaseHas('activity_logs', ['action' => 'mail.failed']);

    $this->travel(25)->hours();
    $this->post("/u/{$poll->public_id}/antwort", ['name' => 'Eva', 'email' => 'eva@example.com']);
    Mail::assertSent(VoteReceiptMail::class, 1);
});

it('keeps the mailed edit link valid when a repeated vote cannot be mailed', function () {
    [$poll] = createPoll();
    $this->post("/u/{$poll->public_id}/antwort", ['name' => 'Max', 'email' => 'max@example.com']);
    $hash = $poll->participants()->sole()->edit_token_hash;
    useUpMailLimit();

    $this->post("/u/{$poll->public_id}/antwort", ['name' => 'Fake', 'email' => 'max@example.com'])->assertSessionHasErrors('email');

    expect($poll->participants()->sole()->edit_token_hash)->toBe($hash);
});

it('still sends the final date from the reserve', function () {
    [$poll, $token] = createPoll();
    useUpMailLimit();

    carryCookies($this->get("/u/{$poll->public_id}/verwalten/{$token}"), 'zf_manage');
    $this->post("/u/{$poll->public_id}/festlegen", ['option_id' => $poll->options()->first()->id])->assertSessionHasNoErrors();

    Mail::assertSent(FinalDateMail::class, 1);
});

it('never blocks sign-in links for existing accounts', function () {
    User::factory()->create(['email' => 'erika@example.com']);
    useUpMailLimit(all: true);

    $known = $this->post('/anmelden/link', ['email' => 'erika@example.com']);
    $unknown = $this->post('/anmelden/link', ['email' => 'neu@example.com']);

    Mail::assertSent(MagicLinkMail::class, 1);
    Mail::assertSent(MagicLinkMail::class, fn (MagicLinkMail $mail) => $mail->hasTo('erika@example.com'));
    expect($unknown->getStatusCode())->toBe($known->getStatusCode())
        ->and($unknown->headers->get('Location'))->toBe($known->headers->get('Location'))
        ->and(MagicLink::query()->where('email', 'neu@example.com')->exists())->toBeFalse();
});
