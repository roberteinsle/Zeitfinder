<?php

namespace App\Modules\Polls\Actions;

use App\Models\User;
use App\Modules\Polls\Enums\Answer;
use App\Modules\Polls\Events\DuplicateVoteAttempted;
use App\Modules\Polls\Events\ParticipantVoted;
use App\Modules\Polls\Exceptions\DuplicateNameException;
use App\Modules\Polls\Exceptions\DuplicateParticipantException;
use App\Modules\Polls\Exceptions\PollClosedException;
use App\Modules\Polls\Exceptions\PollFullException;
use App\Modules\Polls\Models\Participant;
use App\Modules\Polls\Models\Poll;
use App\Support\ActivityLogger;
use App\Support\MailDelivery;
use App\Support\Registries\DomainEventRegistry;
use App\Support\Tokens;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Records or updates the answers of one participant. Each email address can vote
 * once per poll; a second attempt sends the address owner an edit link instead.
 *
 * Polls with require_email = false also accept votes without an address. Those
 * cannot be checked for duplicates by address, so a name that already voted in
 * the poll is refused instead (the person can tell themselves apart, e.g. with an
 * initial). No IP or browser fingerprinting: that would not fit data minimisation.
 */
final class SubmitVote
{
    public const MAX_PARTICIPANTS = 500;

    /** Edit-link mails one address gets per hour after repeated attempts, across all polls. */
    public const DUPLICATE_MAILS_PER_HOUR = 3;

    public function __construct(
        private readonly DomainEventRegistry $events,
        private readonly ActivityLogger $activity,
        private readonly MailDelivery $delivery,
    ) {}

    /**
     * @param  array<int|string, string>  $answers  option id => answer value
     * @return array{0: Participant, 1: string|null} participant and plain edit token (new participants only)
     *
     * @throws DuplicateParticipantException
     * @throws DuplicateNameException
     * @throws PollClosedException
     * @throws PollFullException
     */
    public function create(Poll $poll, string $name, ?string $email, array $answers, ?User $user = null): array
    {
        $this->ensureOpen($poll);
        $email = $email !== null ? mb_strtolower(trim($email)) : '';
        $email = $email !== '' ? $email : null;

        if ($email === null) {
            if ($poll->require_email) {
                throw ValidationException::withMessages(['email' => __('Bitte gib deine E-Mail-Adresse an.')]);
            }
            if ($this->nameTaken($poll, $name)) {
                throw new DuplicateNameException;
            }
        } else {
            $existing = $poll->participants()->where('email', $email)->first();
            if ($existing !== null) {
                $this->rejectDuplicate($poll, $existing);
            }
        }

        if ($poll->participants()->count() >= self::MAX_PARTICIPANTS) {
            throw new PollFullException;
        }

        [$token, $hash] = Tokens::generate();

        try {
            $participant = DB::transaction(function () use ($poll, $name, $email, $answers, $user, $hash) {
                $participant = new Participant(['name' => $name]);
                $participant->forceFill([
                    'poll_id' => $poll->id,
                    'user_id' => $user?->id,
                    'email' => $email,
                    'edit_token_hash' => $hash,
                ])->save();

                $this->storeAnswers($poll, $participant, $answers);

                return $participant;
            });
        } catch (UniqueConstraintViolationException $e) {
            if ($email === null) {
                throw $e;
            }
            // Two submissions with the same address at the same time.
            $existing = $poll->participants()->where('email', $email)->firstOrFail();
            $this->rejectDuplicate($poll, $existing);
        }

        $this->activity->log('participant.created', $participant, ['poll_id' => $poll->id, 'name' => $name]);
        $this->events->dispatch(new ParticipantVoted($poll, $participant, true, $token));

        return [$participant, $token];
    }

    /**
     * @param  array<int|string, string>  $answers
     *
     * @throws PollClosedException
     */
    public function update(Poll $poll, Participant $participant, string $name, array $answers): void
    {
        $this->ensureOpen($poll);
        abort_unless($participant->poll_id === $poll->id, 404);

        DB::transaction(function () use ($poll, $participant, $name, $answers) {
            $participant->fill(['name' => $name])->save();
            $this->storeAnswers($poll, $participant, $answers);
        });

        $this->activity->log('participant.updated', $participant, ['poll_id' => $poll->id, 'name' => $name]);
        $this->events->dispatch(new ParticipantVoted($poll, $participant, false));
    }

    /**
     * @param  array<int|string, string>  $answers
     */
    private function storeAnswers(Poll $poll, Participant $participant, array $answers): void
    {
        $now = now();
        $rows = [];

        foreach ($poll->options()->pluck('id') as $optionId) {
            $answer = Answer::tryFrom((string) ($answers[$optionId] ?? '')) ?? Answer::No;
            if ($answer === Answer::Maybe && ! $poll->allow_maybe) {
                $answer = Answer::No;
            }
            $rows[] = [
                'participant_id' => $participant->id,
                'poll_option_id' => $optionId,
                'answer' => $answer->value,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('votes')->upsert($rows, ['participant_id', 'poll_option_id'], ['answer', 'updated_at']);
    }

    private function nameTaken(Poll $poll, string $name): bool
    {
        return $poll->participants()
            ->whereRaw('lower(name) = ?', [mb_strtolower(trim($name))])
            ->exists();
    }

    /**
     * @throws DuplicateParticipantException
     */
    private function rejectDuplicate(Poll $poll, Participant $existing): never
    {
        $this->activity->log('participant.duplicate_attempt', $existing, ['poll_id' => $poll->id]);

        // Rotate the edit token and mail it to the owner of the address. Anybody can type in a
        // foreign address, so the mails are limited per address, whatever poll or IP they come
        // from. Past this or the daily mail limit the token stays as it is: the link mailed last
        // keeps working.
        if (! $this->delivery->hasRoom()) {
            throw new DuplicateParticipantException;
        }
        RateLimiter::attempt('duplicate-vote-mail:'.hash('sha256', (string) $existing->email), self::DUPLICATE_MAILS_PER_HOUR, function () use ($poll, $existing) {
            [$token, $hash] = Tokens::generate();
            $existing->forceFill(['edit_token_hash' => $hash])->save();
            $this->events->dispatch(new DuplicateVoteAttempted($poll, $existing, $token));
        }, 3600);

        throw new DuplicateParticipantException;
    }

    private function ensureOpen(Poll $poll): void
    {
        if (! $poll->isOpen()) {
            throw new PollClosedException;
        }
    }
}
