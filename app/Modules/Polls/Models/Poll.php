<?php

namespace App\Modules\Polls\Models;

use App\Models\User;
use App\Modules\Polls\Enums\PollStatus;
use Database\Factories\PollFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property int|null $user_id
 * @property string $admin_token_hash
 * @property string $title
 * @property string|null $description
 * @property string|null $location
 * @property string $organizer_name
 * @property string $organizer_email
 * @property bool $allow_maybe
 * @property bool $notify_on_vote
 * @property bool $require_email
 * @property PollStatus $status
 * @property int|null $final_option_id
 * @property Carbon|null $finalized_at
 * @property Carbon|null $closes_at
 * @property Carbon|null $closed_at
 * @property Carbon|null $results_mail_due_at
 * @property Carbon|null $results_mailed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, PollOption> $options
 * @property-read Collection<int, Participant> $participants
 * @property-read PollOption|null $finalOption
 * @property-read User|null $user
 */
#[UseFactory(PollFactory::class)]
class Poll extends Model
{
    /** @use HasFactory<PollFactory> */
    use HasFactory;

    /**
     * public_id, user_id, admin_token_hash, status, final_*, closed_at and results_* are internal (forceFill).
     *
     * @var list<string>
     */
    protected $fillable = ['title', 'description', 'location', 'organizer_name', 'organizer_email', 'allow_maybe', 'notify_on_vote', 'require_email', 'closes_at'];

    protected $hidden = ['admin_token_hash'];

    protected $attributes = [
        'status' => 'open',
        'allow_maybe' => true,
        'notify_on_vote' => false,
        'require_email' => true,
    ];

    protected function casts(): array
    {
        return [
            'allow_maybe' => 'boolean',
            'notify_on_vote' => 'boolean',
            'require_email' => 'boolean',
            'status' => PollStatus::class,
            'finalized_at' => 'datetime',
            'closes_at' => 'datetime',
            'closed_at' => 'datetime',
            'results_mail_due_at' => 'datetime',
            'results_mailed_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * @return HasMany<PollOption, $this>
     */
    public function options(): HasMany
    {
        return $this->hasMany(PollOption::class)->orderBy('starts_at')->orderBy('id');
    }

    /**
     * @return HasMany<Participant, $this>
     */
    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class)->orderBy('created_at')->orderBy('id');
    }

    /**
     * @return BelongsTo<PollOption, $this>
     */
    public function finalOption(): BelongsTo
    {
        return $this->belongsTo(PollOption::class, 'final_option_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Accepts votes: not closed, not finalized and the deadline (if any) has not passed yet.
     * The deadline counts at once, even before the heartbeat has marked the poll as closed.
     */
    public function isOpen(): bool
    {
        return $this->status === PollStatus::Open && ! $this->deadlinePassed();
    }

    /**
     * Voting has ended without a final date (closed by hand or at the deadline).
     */
    public function isClosed(): bool
    {
        return $this->status === PollStatus::Closed
            || ($this->status === PollStatus::Open && $this->deadlinePassed());
    }

    /**
     * The status as people see it: an open poll past its deadline already counts as closed.
     */
    public function displayStatus(): PollStatus
    {
        return $this->isClosed() ? PollStatus::Closed : $this->status;
    }

    public function deadlinePassed(): bool
    {
        return $this->closes_at !== null && ! $this->closes_at->isFuture();
    }

    public function isFinalized(): bool
    {
        return $this->status === PollStatus::Finalized;
    }
}
