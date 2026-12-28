<?php

namespace App\Modules\Polls\Support;

use App\Models\User;
use App\Modules\Polls\Models\Participant;
use App\Modules\Polls\Models\Poll;
use Illuminate\Database\Eloquent\Builder;

/**
 * What belongs to an account in this module: its own polls and its votes in any poll
 * (by account or by the verified account address, as on the account page).
 */
final class AccountPolls
{
    /**
     * @return list<string>
     */
    public static function summary(User $user): array
    {
        $polls = self::polls($user)->count();
        $votes = self::votesElsewhere($user)->count();

        return array_values(array_filter([
            $polls > 0 ? trans_choice('{1} :count Umfrage mit allen Antworten der Teilnehmenden|[2,*] :count Umfragen mit allen Antworten der Teilnehmenden', $polls, ['count' => $polls]) : null,
            $votes > 0 ? trans_choice('{1} deine Antwort in :count anderen Umfrage|[2,*] deine Antworten in :count anderen Umfragen', $votes, ['count' => $votes]) : null,
        ]));
    }

    public static function delete(User $user): int
    {
        $votes = (int) self::votesElsewhere($user)->delete();

        return $votes + (int) self::polls($user)->delete();
    }

    /**
     * @return Builder<Poll>
     */
    private static function polls(User $user): Builder
    {
        return Poll::query()->where('user_id', $user->id);
    }

    /**
     * @return Builder<Participant>
     */
    private static function votesElsewhere(User $user): Builder
    {
        return Participant::query()
            ->where(fn (Builder $q) => $q->where('user_id', $user->id)->orWhere('email', mb_strtolower($user->email)))
            ->whereNotIn('poll_id', self::polls($user)->select('id'));
    }
}
