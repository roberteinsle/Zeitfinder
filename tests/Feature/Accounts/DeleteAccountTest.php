<?php

use App\Models\ActivityLog;
use App\Models\User;
use App\Modules\Accounts\Models\MagicLink;
use App\Modules\Polls\Actions\SubmitVote;
use App\Modules\Polls\Models\Participant;
use App\Modules\Polls\Models\Poll;

it('requires sign-in', function () {
    $this->get('/konto/loeschen')->assertRedirect('/anmelden');
    $this->delete('/konto', ['email' => 'erika@example.com'])->assertRedirect('/anmelden');
});

it('shows what will be deleted', function () {
    $user = User::factory()->create(['email' => 'erika@example.com']);
    createPoll(user: $user);
    createPoll(user: $user);
    [$foreign] = createPoll(['organizer_email' => 'max@example.com']);
    app(SubmitVote::class)->create($foreign, 'Erika', 'erika@example.com', []);

    $this->actingAs($user)->get('/konto/sicherheit')->assertSee(route('account.delete'));
    $this->actingAs($user)->get('/konto/loeschen')->assertOk()
        ->assertSee('2 Umfragen mit allen Antworten')
        ->assertSee('deine Antwort in 1 anderen Umfrage');
});

it('deletes the account with its polls and votes, and nothing of anybody else', function () {
    $user = User::factory()->create(['email' => 'erika@example.com']);
    $other = User::factory()->create(['email' => 'max@example.com']);
    [$own] = createPoll(user: $user);
    app(SubmitVote::class)->create($own, 'Max', 'max@example.com', []);
    [$foreign] = createPoll(['organizer_email' => 'max@example.com'], $other);
    app(SubmitVote::class)->create($foreign, 'Erika', 'erika@example.com', []);
    app(SubmitVote::class)->create($foreign, 'Lisa', 'lisa@example.com', []);
    [$anonymous] = createPoll();
    MagicLink::query()->create(['email' => 'erika@example.com', 'token_hash' => str_repeat('a', 64), 'expires_at' => now()->addMinutes(5)]);

    $this->actingAs($user)->delete('/konto', ['email' => ' Erika@Example.com '])
        ->assertRedirect('/')->assertSessionHas('status');

    $this->assertGuest();
    $this->get('/konto')->assertRedirect('/anmelden');
    expect(User::query()->pluck('email')->all())->toBe(['max@example.com'])
        ->and(Poll::query()->orderBy('id')->pluck('id')->all())->toBe([$foreign->id, $anonymous->id])
        ->and(Participant::query()->pluck('email')->all())->toBe(['lisa@example.com'])
        ->and(MagicLink::query()->count())->toBe(0);

    $log = ActivityLog::query()->where('action', 'user.deleted_own_account')->sole();
    expect($log->user_id)->toBeNull()
        ->and($log->properties)->toBe(['deleted' => ['polls' => 2]])
        ->and(json_encode($log->properties))->not->toContain('erika');
});

it('keeps the account when the address does not match', function (?string $email) {
    $user = User::factory()->create(['email' => 'erika@example.com']);

    $this->actingAs($user)->delete('/konto', ['email' => $email])->assertSessionHasErrors('email');

    expect(User::query()->count())->toBe(1);
})->with(['max@example.com', '', null, "' OR '1'='1"]);

it('does not let admins delete themselves', function () {
    $admin = User::factory()->admin()->create(['email' => 'erika@example.com']);

    $this->actingAs($admin)->get('/konto/loeschen')->assertOk()->assertDontSee('Konto endgültig löschen');
    $this->actingAs($admin)->delete('/konto', ['email' => 'erika@example.com'])->assertSessionHasErrors('email');

    expect(User::query()->count())->toBe(1);
});

it('rate limits attempts', function () {
    $this->actingAs(User::factory()->create());

    foreach (range(1, 5) as $i) {
        $this->delete('/konto', ['email' => 'falsch@example.com'])->assertRedirect();
    }
    $this->delete('/konto', ['email' => 'falsch@example.com'])->assertTooManyRequests();
});
