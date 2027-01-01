<?php

use App\Enums\RegistrationMode;
use App\Filament\Pages\RegistrationSettings;
use App\Filament\Resources\InvitationRequests\InvitationRequestResource;
use App\Filament\Resources\InvitationRequests\Pages\ManageInvitationRequests;
use App\Models\ActivityLog;
use App\Models\RegistrationSetting;
use App\Models\User;
use App\Modules\Accounts\Actions\SendInvitation;
use App\Modules\Accounts\Enums\InvitationStatus;
use App\Modules\Accounts\Http\Middleware\EnsurePasskeySession;
use App\Modules\Accounts\Mail\InvitationConfirmMail;
use App\Modules\Accounts\Mail\InvitationMail;
use App\Modules\Accounts\Mail\InvitationReceivedMail;
use App\Modules\Accounts\Mail\InvitationRequestedMail;
use App\Modules\Accounts\Mail\MagicLinkMail;
use App\Modules\Accounts\Models\InvitationRequest;
use App\Modules\Accounts\Models\MagicLink;
use App\Modules\Polls\Models\Poll;
use App\Support\Maintenance;
use App\Support\Tokens;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(fn () => Mail::fake());

/** @param array<string, string|null> $overrides */
function invitationForm(array $overrides = []): array
{
    return [
        'first_name' => 'Max', 'last_name' => 'Mustermann', 'email' => ' Max@Example.com ',
        'phone' => '', 'message' => 'Aus dem Sportverein.', ...$overrides,
    ];
}

/** @param array<string, mixed> $attributes */
function invitationRequest(array $attributes = []): InvitationRequest
{
    $request = new InvitationRequest;
    $request->forceFill([
        'first_name' => 'Max', 'last_name' => 'Mustermann', 'email' => 'max@example.com', 'message' => 'Aus dem Sportverein.',
        'status' => InvitationStatus::Pending, 'requested_at' => now(), ...$attributes,
    ])->save();

    return $request;
}

/** Sends an invitation and returns the path of the link in the mail. */
function invite(InvitationRequest $request): string
{
    Mail::fake();
    expect(app(SendInvitation::class)(User::factory()->admin()->create(), $request))->toBeTrue();
    $url = '';
    Mail::assertSent(InvitationMail::class, function (InvitationMail $mail) use (&$url, $request) {
        $url = $mail->url;

        return $mail->hasTo($request->email);
    });

    return (string) parse_url($url, PHP_URL_PATH);
}

function signInAsAdmin(): User
{
    $admin = User::factory()->admin()->create();
    test()->actingAs($admin)->withSession([EnsurePasskeySession::SESSION_KEY => time()]);

    return $admin;
}

// --- No account without an invitation --------------------------------------------------------

it('is invite-only by default', function () {
    expect(RegistrationSetting::current()->mode)->toBe(RegistrationMode::Invite);
});

it('sends no sign-in link to unknown addresses and answers the same', function (RegistrationMode $mode) {
    registrationMode($mode);
    User::factory()->create(['email' => 'erika@example.com']);

    $known = $this->post('/anmelden/link', ['email' => 'erika@example.com']);
    $knownStatus = session('status');
    $unknown = $this->post('/anmelden/link', ['email' => 'neu@example.com']);

    expect($unknown->status())->toBe($known->status())->and(session('status'))->toBe($knownStatus);
    Mail::assertSent(MagicLinkMail::class, 1);
    Mail::assertSent(MagicLinkMail::class, fn (MagicLinkMail $mail) => $mail->hasTo('erika@example.com'));
})->with([RegistrationMode::Invite, RegistrationMode::Closed]);

it('creates no account from a sign-in link that is still around', function () {
    [$plain, $hash] = Tokens::generate();
    MagicLink::query()->create(['email' => 'neu@example.com', 'token_hash' => $hash, 'expires_at' => now()->addMinutes(5)]);

    $this->post("/anmelden/link/{$plain}")->assertRedirect('/anmelden')->assertSessionHasErrors('email');

    $this->assertGuest();
    expect(User::query()->count())->toBe(0);
});

it('offers passkey registration to signed-in users only', function () {
    $this->getJson('/user/passkeys/options')->assertUnauthorized();
    $this->postJson('/user/passkeys')->assertUnauthorized();
});

it('always lets the address in ADMIN_EMAIL create its account', function () {
    registrationMode(RegistrationMode::Closed);
    config(['zeitfinder.admin_email' => 'Admin@example.com']);

    $this->post('/anmelden/link', ['email' => 'admin@example.com']);

    $url = '';
    Mail::assertSent(MagicLinkMail::class, function (MagicLinkMail $mail) use (&$url) {
        $url = $mail->url;

        return true;
    });
    $this->post((string) parse_url($url, PHP_URL_PATH));
    expect(User::query()->sole()->is_admin)->toBeTrue();
});

// --- Polls -----------------------------------------------------------------------------------

it('lets only signed-in users create polls', function () {
    $poll = ['title' => 'Fest', 'organizer_name' => 'Max', 'organizer_email' => 'max@example.com', 'options' => [['date' => '2030-12-01']]];

    $this->get('/neu')->assertRedirect('/anmelden');
    $this->post('/neu', $poll)->assertRedirect('/anmelden');
    expect(Poll::query()->count())->toBe(0);

    $user = User::factory()->create();
    $this->actingAs($user)->get('/neu')->assertOk();
    $this->actingAs($user)->post('/neu', $poll);
    expect(Poll::query()->sole()->user_id)->toBe($user->id);
});

it('keeps polls that were created without an account working', function () {
    [$poll, $token] = createPoll();

    $this->get("/u/{$poll->public_id}")->assertOk();
    $this->post("/u/{$poll->public_id}/antwort", ['name' => 'Eva', 'email' => 'eva@example.com'])->assertSessionHasNoErrors();
    carryCookies($this->get("/u/{$poll->public_id}/verwalten/{$token}"), 'zf_manage');
    $this->get("/u/{$poll->public_id}/verwalten")->assertOk();
    $this->post("/u/{$poll->public_id}/festlegen", ['option_id' => $poll->options()->firstOrFail()->id])->assertSessionHasNoErrors();

    expect($poll->refresh()->isFinalized())->toBeTrue();
});

// --- Request ---------------------------------------------------------------------------------

/** Sends the form and returns the path of the confirmation link in the mail. */
function requestAndGetConfirmPath(array $overrides = []): string
{
    Mail::fake();
    test()->post('/einladung', invitationForm($overrides))->assertRedirect('/einladung')->assertSessionHas('invitation_requested', true);
    $url = '';
    Mail::assertSent(InvitationConfirmMail::class, function (InvitationConfirmMail $mail) use (&$url) {
        $url = $mail->url;

        return true;
    });

    return (string) parse_url($url, PHP_URL_PATH);
}

it('first asks only the person to confirm the address', function () {
    User::factory()->admin()->create(['email' => 'admin@example.com']);

    $path = requestAndGetConfirmPath(['first_name' => 'Gewinnspiel']);

    $request = InvitationRequest::query()->sole();
    expect($request->email)->toBe('max@example.com')
        ->and($request->phone)->toBeNull()
        ->and($request->status)->toBe(InvitationStatus::Unconfirmed)
        ->and($request->token_hash)->toBe(Tokens::hash(basename($path)));
    Mail::assertSentCount(1);
    // Anybody can type in any address, so the mail repeats nothing from the form.
    Mail::assertSent(InvitationConfirmMail::class, fn (InvitationConfirmMail $mail) => $mail->hasTo('max@example.com') && ! str_contains($mail->render(), 'Gewinnspiel'));
    $this->get('/einladung')->assertSee('Bitte bestätige deine E-Mail-Adresse');

    signInAsAdmin();
    Livewire::test(ManageInvitationRequests::class)->assertCanNotSeeTableRecords([$request]);
    expect(InvitationRequestResource::getNavigationBadge())->toBeNull();
});

it('tells the admins and thanks the person after the confirmation, once', function () {
    User::factory()->admin()->create(['email' => 'admin@example.com']);
    User::factory()->admin()->blocked()->create(['email' => 'gesperrt@example.com']);
    config(['zeitfinder.credit.name' => 'Erika Mustermann']);
    $path = requestAndGetConfirmPath(['first_name' => 'Max [Link](https://example.org)']);

    Mail::fake();
    $this->get($path)->assertOk()->assertSee('E-Mail-Adresse bestätigen');
    Mail::assertNothingSent();

    $this->post($path)->assertRedirect('/einladung')->assertSessionHas('invitation_confirmed', true);
    $this->get('/einladung')->assertSee('sobald Erika Mustermann die Einladung bestätigt hat');
    $this->post($path)->assertSessionHasErrors('link');

    expect(InvitationRequest::query()->sole()->status)->toBe(InvitationStatus::Pending);
    Mail::assertSentCount(2);
    Mail::assertSent(InvitationRequestedMail::class, fn (InvitationRequestedMail $mail) => $mail->hasTo('admin@example.com')
        && str_ends_with($mail->url, '/admin/einladungen') && ! str_contains($mail->render(), 'Max'));
    Mail::assertSent(InvitationReceivedMail::class, fn (InvitationReceivedMail $mail) => $mail->hasTo('max@example.com')
        && str_contains(html_entity_decode($mail->render()), 'sobald Erika Mustermann die Einladung bestätigt hat')
        && ! str_contains($mail->render(), 'href="https://example.org"'));
    expect((string) json_encode(ActivityLog::query()->where('action', 'like', 'invitation.%')->pluck('properties')))->not->toContain('max');
});

it('does not confirm with an expired, manipulated, malformed or invitation link', function () {
    $path = requestAndGetConfirmPath();

    $this->post('/einladung/bestaetigen/'.str_repeat('a', 64))->assertSessionHasErrors('link');
    foreach ([str_repeat('a', 63), str_repeat('A', 64), ...array_map('rawurlencode', sqlInjectionPayloads())] as $token) {
        $this->post('/einladung/bestaetigen/'.$token)->assertNotFound();
    }
    // The two kinds of links are not interchangeable.
    $this->post('/einladung/'.basename($path))->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->travel(7 * 24 + 1)->hours();
    $this->post($path)->assertSessionHasErrors('link');
    expect(InvitationRequest::query()->sole()->status)->toBe(InvitationStatus::Unconfirmed);
});

it('sends a new confirmation link when somebody asks again', function () {
    $first = requestAndGetConfirmPath();
    $second = requestAndGetConfirmPath(['message' => 'Noch einmal.']);

    $this->post($first)->assertSessionHasErrors('link');
    $this->post($second)->assertSessionHas('invitation_confirmed', true);
    expect(InvitationRequest::query()->sole()->message)->toBe('Noch einmal.');
});

it('uses ADMIN_EMAIL while there is no admin account', function () {
    config(['zeitfinder.admin_email' => 'admin@example.com']);

    $this->post(requestAndGetConfirmPath());

    Mail::assertSent(InvitationRequestedMail::class, fn (InvitationRequestedMail $mail) => $mail->hasTo('admin@example.com'));
});

it('asks with the configured name only', function () {
    $this->get('/einladung')->assertSee('Woher kennst du uns?');

    config(['zeitfinder.credit.name' => 'Erika Mustermann']);
    $this->get('/einladung')->assertSee('Woher kennst du Erika Mustermann?');

    RegistrationSetting::current()->update(['host_name' => 'Erika']);
    $this->get('/einladung')->assertSee('Woher kennst du Erika?');
});

it('validates the request', function (array $overrides, string $field) {
    $this->post('/einladung', invitationForm($overrides))->assertSessionHasErrors($field);
    expect(InvitationRequest::query()->count())->toBe(0);
})->with([
    [['first_name' => ''], 'first_name'],
    [['last_name' => str_repeat('a', 61)], 'last_name'],
    [['email' => 'keine-mail'], 'email'],
    [['phone' => str_repeat('1', 51)], 'phone'],
    [['message' => ''], 'message'],
    [['message' => str_repeat('a', 1001)], 'message'],
]);

it('rejects sql injection payloads in the email field', function (string $payload) {
    $response = $this->post('/einladung', invitationForm(['email' => $payload]));

    $response->assertSessionHasErrors('email');
    expect($response->status())->toBeLessThan(500)->and(InvitationRequest::query()->count())->toBe(0);
})->with(sqlInjectionPayloads());

it('answers people with an account the same way and mails them a sign-in link', function () {
    User::factory()->create(['email' => 'max@example.com']);

    $this->post('/einladung', invitationForm())->assertRedirect('/einladung')->assertSessionHas('invitation_requested', true);

    expect(InvitationRequest::query()->count())->toBe(0);
    Mail::assertSent(MagicLinkMail::class, 1);
    Mail::assertNotSent(InvitationRequestedMail::class);
});

it('neither overwrites an open request nor a valid invitation', function () {
    $request = invitationRequest();
    $this->post('/einladung', invitationForm(['first_name' => 'Fremd']));
    expect($request->refresh()->first_name)->toBe('Max')->and($request->status)->toBe(InvitationStatus::Pending);
    Mail::assertSent(InvitationReceivedMail::class, 1);

    invite($request);
    $hash = $request->refresh()->token_hash;
    $this->post('/einladung', invitationForm(['first_name' => 'Fremd']));
    expect($request->refresh()->token_hash)->toBe($hash);
    Mail::assertNotSent(InvitationConfirmMail::class);
    Mail::assertNotSent(InvitationRequestedMail::class);
});

it('reopens rejected requests and expired invitations', function (array $state) {
    $request = invitationRequest([...$state, 'decided_at' => now()->subDays(8)]);

    $this->post(requestAndGetConfirmPath(['message' => 'Noch einmal.']));

    expect($request->refresh()->status)->toBe(InvitationStatus::Pending)
        ->and($request->message)->toBe('Noch einmal.')
        ->and($request->token_hash)->toBeNull();
})->with([
    'rejected' => [['status' => InvitationStatus::Rejected]],
    'expired' => [['status' => InvitationStatus::Invited, 'token_hash' => str_repeat('a', 64), 'expires_at' => '2020-01-01']],
]);

it('ignores form bots and limits requests', function () {
    $this->post('/einladung', invitationForm(['homepage' => 'https://spam.example.org']))->assertSessionHas('invitation_requested');
    expect(InvitationRequest::query()->count())->toBe(0);

    foreach (range(1, 4) as $i) {
        $this->post('/einladung', invitationForm(['email' => "max{$i}@example.com"]))->assertRedirect();
    }
    $this->post('/einladung', invitationForm(['email' => 'max5@example.com']))->assertTooManyRequests();
});

it('has no request form unless invite-only', function (RegistrationMode $mode) {
    registrationMode($mode);

    $this->get('/einladung')->assertNotFound();
    $this->post('/einladung', invitationForm())->assertNotFound();
    foreach (['/', '/anmelden'] as $path) {
        $this->get($path)->assertOk()->assertDontSee(route('invitation.request'));
    }
})->with([RegistrationMode::Open, RegistrationMode::Closed]);

// --- Accepting -------------------------------------------------------------------------------

it('creates the account only on POST, once, and signs in', function () {
    $path = invite(invitationRequest());
    expect(InvitationRequest::query()->sole()->token_hash)->toBe(Tokens::hash(basename($path)));

    $this->get($path)->assertOk()->assertSee('Konto anlegen')->assertSee('content="noindex"', false);
    expect(User::query()->where('email', 'max@example.com')->exists())->toBeFalse();

    $this->post($path)->assertRedirect('/konto')->assertSessionHas('suggest_passkey', true);
    $user = User::query()->where('email', 'max@example.com')->sole();
    $this->assertAuthenticatedAs($user);
    expect($user->name)->toBe('Max Mustermann')->and($user->is_admin)->toBeFalse()
        ->and(InvitationRequest::query()->count())->toBe(0);

    $this->post('/abmelden');
    $this->post($path)->assertRedirect('/anmelden')->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('is valid for seven days', function () {
    $path = invite(invitationRequest());

    $this->travel(7 * 24 + 1)->hours();
    $this->post($path)->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->travel(-2)->hours();
    $this->post($path)->assertRedirect('/konto');
});

it('never signs in to an existing account', function () {
    $path = invite(invitationRequest());
    User::factory()->create(['email' => 'max@example.com']);

    $this->post($path)->assertRedirect('/anmelden')->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('pauses invitations while the registration is closed', function () {
    $path = invite(invitationRequest());

    registrationMode(RegistrationMode::Closed);
    $this->post($path)->assertSessionHasErrors('email');

    registrationMode(RegistrationMode::Invite);
    $this->post($path)->assertRedirect('/konto');
});

it('rejects manipulated and malformed links', function () {
    invite(invitationRequest());

    $this->post('/einladung/'.str_repeat('a', 64))->assertSessionHasErrors('email');
    foreach ([str_repeat('a', 63), str_repeat('A', 64), ...array_map('rawurlencode', sqlInjectionPayloads())] as $token) {
        $this->post('/einladung/'.$token)->assertNotFound();
    }
    $this->assertGuest();
});

// --- Admin area ------------------------------------------------------------------------------

it('lets admins invite, resend and reject', function () {
    $request = invitationRequest();
    signInAsAdmin();
    expect(InvitationRequestResource::getNavigationBadge())->toBe('1');

    Livewire::test(ManageInvitationRequests::class)->assertSee(['Max Mustermann', 'Aus dem Sportverein.'])
        ->callAction(TestAction::make('invite')->table($request))->assertNotified('Einladung gesendet');
    $first = $request->refresh()->token_hash;
    expect($request->status)->toBe(InvitationStatus::Invited);

    Livewire::test(ManageInvitationRequests::class)->callAction(TestAction::make('invite')->table($request));
    expect($request->refresh()->token_hash)->not->toBe($first);
    Mail::assertSent(InvitationMail::class, 2);

    Livewire::test(ManageInvitationRequests::class)->callAction(TestAction::make('reject')->table($request));
    expect($request->refresh()->status)->toBe(InvitationStatus::Rejected)->and($request->token_hash)->toBeNull();
    Mail::assertSent(InvitationMail::class, 2);

    Livewire::test(ManageInvitationRequests::class)->callAction(TestAction::make('delete')->table($request));
    expect(InvitationRequest::query()->count())->toBe(0);
});

it('frees the address at once when an admin deletes the request', function (array $state) {
    $ask = fn (string $ip) => $this->withServerVariables(['REMOTE_ADDR' => $ip])->post('/einladung', invitationForm());
    foreach (range(1, 3) as $i) {
        $ask("192.0.2.{$i}")->assertRedirect();
    }
    $ask('192.0.2.4')->assertTooManyRequests();
    $request = InvitationRequest::query()->sole();
    $request->forceFill($state)->save();

    $admin = signInAsAdmin();
    Livewire::test(ManageInvitationRequests::class)->callAction(TestAction::make('delete')->table($request))->assertHasNoActionErrors();
    expect(InvitationRequest::query()->count())->toBe(0)->and($admin->exists)->toBeTrue();
    auth()->logout();

    $this->post('/einladung/'.str_repeat('c', 64))->assertSessionHasErrors('email');
    $ask('192.0.2.5')->assertRedirect('/einladung')->assertSessionHas('invitation_requested', true);
    expect(InvitationRequest::query()->sole()->status)->toBe(InvitationStatus::Unconfirmed);
})->with([
    'open' => [['status' => InvitationStatus::Pending, 'token_hash' => null, 'expires_at' => null]],
    'invited' => [['status' => InvitationStatus::Invited, 'token_hash' => hash('sha256', str_repeat('c', 64)), 'expires_at' => '2099-01-01']],
    'rejected' => [['status' => InvitationStatus::Rejected, 'token_hash' => null, 'expires_at' => null]],
]);

it('keeps the request unchanged when the mail fails or the account exists', function () {
    $request = invitationRequest();
    signInAsAdmin();

    Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('SMTP down'));
    Livewire::test(ManageInvitationRequests::class)->callAction(TestAction::make('invite')->table($request))
        ->assertNotified('Die E-Mail konnte nicht gesendet werden.');
    expect($request->refresh()->status)->toBe(InvitationStatus::Pending)->and($request->token_hash)->toBeNull();

    User::factory()->create(['email' => 'max@example.com']);
    Livewire::test(ManageInvitationRequests::class)->callAction(TestAction::make('invite')->table($request))
        ->assertNotified('Zu dieser Adresse gibt es bereits ein Konto.');
    expect($request->refresh()->status)->toBe(InvitationStatus::Pending);
});

it('lets admins change the mode', function () {
    signInAsAdmin();

    $this->get('/admin/registrierung')->assertOk();
    Livewire::test(RegistrationSettings::class)
        ->fillForm(['mode' => 'closed', 'host_name' => ' Erika '])->call('save')->assertHasNoFormErrors();
    expect(RegistrationSetting::current()->mode)->toBe(RegistrationMode::Closed)
        ->and(RegistrationSetting::current()->host_name)->toBe('Erika')
        ->and(ActivityLog::query()->where('action', 'registration.updated')->exists())->toBeTrue();

    Livewire::test(RegistrationSettings::class)->fillForm(['mode' => 'alle'])->call('save')->assertHasFormErrors(['mode']);
});

it('keeps everybody else out of the admin pages', function () {
    foreach (['/admin/einladungen', '/admin/registrierung'] as $path) {
        $this->get($path)->assertRedirect();
    }

    $user = User::factory()->create();
    $this->actingAs($user)->withSession([EnsurePasskeySession::SESSION_KEY => time()]);
    foreach (['/admin/einladungen', '/admin/registrierung'] as $path) {
        $this->get($path)->assertForbidden();
    }
    expect($user->can('update', invitationRequest()))->toBeFalse();
});

// --- Retention and landing page --------------------------------------------------------------

it('deletes requests after their period', function () {
    $keep = [
        invitationRequest(['email' => 'a@example.com', 'status' => InvitationStatus::Rejected, 'decided_at' => now()->subDays(29)]),
        invitationRequest(['email' => 'b@example.com', 'status' => InvitationStatus::Invited, 'expires_at' => now()->subDays(29)]),
        invitationRequest(['email' => 'c@example.com', 'requested_at' => now()->subMonths(5)]),
    ];
    $keep[] = invitationRequest(['email' => 'g@example.com', 'status' => InvitationStatus::Unconfirmed, 'expires_at' => now()->addHour()]);
    invitationRequest(['email' => 'h@example.com', 'status' => InvitationStatus::Unconfirmed, 'expires_at' => now()->subHour()]);
    invitationRequest(['email' => 'd@example.com', 'status' => InvitationStatus::Rejected, 'decided_at' => now()->subDays(31)]);
    invitationRequest(['email' => 'e@example.com', 'status' => InvitationStatus::Invited, 'expires_at' => now()->subDays(31)]);
    invitationRequest(['email' => 'f@example.com', 'requested_at' => now()->subMonths(7)]);

    app(Maintenance::class)->run();

    expect(InvitationRequest::query()->orderBy('id')->pluck('id')->all())->toBe(array_column($keep, 'id'));
});

it('offers both ways on the landing page', function () {
    $this->get('/')->assertOk()->assertSee(route('invitation.request'))
        ->assertSee('https://git.example.com/app/wiki/Self-Hosting')
        ->assertDontSee(route('polls.create'));
    $this->get('/datenschutz')->assertSee('Abgelehnte Anfragen löschen wir nach 30 Tagen');

    config(['zeitfinder.source_url' => null]);
    $this->get('/')->assertDontSee('Selbst hosten');

    $this->actingAs(User::factory()->create())->get('/')->assertSee(route('polls.create'))->assertDontSee(route('invitation.request'));
});
