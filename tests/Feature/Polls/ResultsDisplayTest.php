<?php

use App\Modules\Polls\Actions\SubmitVote;
use App\Modules\Polls\Enums\PollStatus;
use App\Modules\Polls\Models\Poll;
use Illuminate\Support\Facades\Mail;

beforeEach(fn () => Mail::fake());

function finalizeFirstOption(Poll $poll): void
{
    $poll->forceFill([
        'status' => PollStatus::Finalized,
        'final_option_id' => $poll->options->first()->id,
        'finalized_at' => now(),
    ])->save();
}

it('shows the location with a copy button once the date is fixed', function () {
    [$poll] = createPoll(['location' => 'Gasthaus <b>Muster</b>']);

    $this->get("/u/{$poll->public_id}")->assertOk()->assertDontSee('Ort kopieren');

    finalizeFirstOption($poll);

    $this->get("/u/{$poll->public_id}")->assertOk()
        ->assertSee('data-copy="final-location"', false)
        ->assertSee('<span id="final-location" class="min-w-0 break-words">Gasthaus &lt;b&gt;Muster&lt;/b&gt;</span>', false)
        ->assertDontSee('<b>Muster</b>', false);
});

it('shows no copy button when the poll has no location', function () {
    [$poll] = createPoll(['location' => null]);
    finalizeFirstOption($poll);

    $this->get("/u/{$poll->public_id}")->assertOk()
        ->assertSee('Der Termin steht fest')
        ->assertDontSee('Ort kopieren');
});

it('lists the names behind each answer without email addresses', function () {
    [$poll] = createPoll();
    [$first, $second, $third] = $poll->options->pluck('id')->all();
    app(SubmitVote::class)->create($poll, 'Max', 'max@example.com', [$first => 'yes', $second => 'maybe', $third => 'no']);
    app(SubmitVote::class)->create($poll, 'Lisa', 'lisa@example.com', [$first => 'yes', $second => 'no', $third => 'no']);

    $this->get("/u/{$poll->public_id}")->assertOk()
        ->assertSeeInOrder(['data-results-list', '2 Ja', 'Max, Lisa', '1 Wenn nötig', 'Max', '1 Nein', 'Lisa', '2 Nein', 'Max, Lisa'], false)
        ->assertDontSee('Noch keine Antwort')
        ->assertDontSee('max@example.com');
});

it('does not show a missing answer to a later option as a no', function () {
    [$poll] = createPoll();
    app(SubmitVote::class)->create($poll, 'Max', 'max@example.com', []);
    $poll->options()->create(['starts_at' => '2030-06-01 10:00:00+00', 'ends_at' => null, 'all_day' => false]);

    $this->get("/u/{$poll->public_id}")->assertOk()->assertSee('1 Noch keine Antwort');
});
