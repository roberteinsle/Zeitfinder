<?php

use App\Modules\Accounts\Mail\MagicLinkMail;
use App\Modules\Notifications\Mail\FinalDateMail;
use App\Modules\Notifications\Mail\NewVoteMail;
use App\Modules\Notifications\Mail\PollClosedMail;
use App\Modules\Notifications\Mail\PollCreatedMail;
use App\Modules\Notifications\Mail\PollResultsMail;
use App\Modules\Notifications\Mail\VoteReceiptMail;
use App\Modules\Polls\Actions\SubmitVote;
use App\Modules\Polls\Support\PollResults;
use App\Support\MailText;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;

/**
 * Every poll mail, with the given text as title, place, organizer and participant name.
 *
 * @return array<string, Mailable>
 */
function mailsWithText(string $text): array
{
    Mail::fake();
    [$poll] = createPoll();
    [$first, $second] = $poll->options->all();
    app(SubmitVote::class)->create($poll, 'Max', 'max@example.com', [$first->id => 'yes', $second->id => 'yes']);
    $poll->refresh()->forceFill(['title' => $text, 'location' => $text, 'organizer_name' => $text]);
    $results = new PollResults($poll);
    $url = 'https://example.com/u/abc';
    $links = ['google' => $url, 'outlook' => $url, 'office365' => $url];

    return [
        'created' => new PollCreatedMail($poll, $url, $url),
        'receipt' => new VoteReceiptMail($poll, $text, $url),
        'duplicate' => new VoteReceiptMail($poll, $text, $url, duplicate: true),
        'new vote' => new NewVoteMail($poll, $text, false, $url),
        'changed vote' => new NewVoteMail($poll, $text, true, $url),
        'closed' => new PollClosedMail($poll, $results, $url, now()->addHour()),
        'results' => new PollResultsMail($poll, $results, $url),
        'final date' => new FinalDateMail($poll, $first, $url, 'ics', $links, $url),
    ];
}

it('shows user input in mails as plain text', function (string $text) {
    $shown = trim((string) preg_replace('/\s+/', ' ', $text));

    foreach (mailsWithText($text) as $kind => $mail) {
        $html = $mail->render();
        $visible = html_entity_decode(strip_tags($html), ENT_QUOTES);

        expect($html)->not->toMatch('/<\w[^>]*(href|src)="[^"]*attacker/', $kind)
            ->and($html)->not->toMatch('/<(em|code|h3|li|img|b)\b/', $kind)
            ->and($visible)->toContain($shown);
        $mail->assertSeeInText($shown);
    }
})->with([
    'link' => '[Klick](https://attacker.example)',
    'image' => '![Bild](https://attacker.example/x.png)',
    'autolink' => '<https://attacker.example>',
    'html' => '<b>fett</b> <a href="https://attacker.example">x</a>',
    'reference link' => "[x]\n\n[x]: https://attacker.example",
    'new block' => "Fest\n\n### Achtung\n\n[Klick](https://attacker.example)",
    'emphasis' => 'Fest *wichtig* _sehr_ `code` \\ ~',
    'list' => '- Müller & Söhne',
]);

it('collapses line breaks and keeps umlauts', function () {
    expect(MailText::plain(" Grüße\n\nan alle ")->toHtml())->toBe('Grüße an alle')
        ->and(MailText::plain(null)->toHtml())->toBe('')
        ->and(MailText::plain('a[b]')->toHtml())->toBe('a&#91;b&#93;');
});

it('uses the colours of the app and no images', function () {
    $mails = ['magic link' => new MagicLinkMail('https://example.com/anmelden/x', 15), ...mailsWithText('Teamessen')];

    foreach ($mails as $kind => $mail) {
        $html = $mail->render();
        expect($html)->toMatch('/class="button button-primary"[^>]*background-color: #1d2433/', $kind)
            ->and($html)->not->toMatch('/#18181b|#52525b|#fafafa|#e4e4e7|#a1a1aa/', $kind)
            ->and($html)->not->toContain('<img');
    }
});

it('has a German footer and fitting wording', function () {
    $mails = mailsWithText('Teamessen');

    foreach ($mails as $mail) {
        $mail->assertSeeInHtml('Alle Rechte vorbehalten.')->assertDontSeeInHtml('All rights reserved');
        $mail->assertSeeInText('Alle Rechte vorbehalten.');
    }
    expect($mails['new vote']->envelope()->subject)->toBe('Teamessen hat bei „Teamessen“ abgestimmt')
        ->and($mails['changed vote']->envelope()->subject)->toBe('Teamessen hat die Antwort bei „Teamessen“ geändert');
    $mails['duplicate']->assertSeeInHtml('mit dieser E-Mail-Adresse wurde');
});
