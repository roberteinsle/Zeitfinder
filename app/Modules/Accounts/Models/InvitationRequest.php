<?php

namespace App\Modules\Accounts\Models;

use App\Modules\Accounts\Enums\InvitationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Somebody asks for an account. The row also holds the hash of the link that is on its way:
 * first to confirm the address, later the invitation. It is deleted when the invitation is
 * accepted.
 *
 * @property int $id
 * @property string $first_name
 * @property string $last_name
 * @property string $email
 * @property string|null $phone
 * @property string $message
 * @property InvitationStatus $status
 * @property string|null $token_hash
 * @property Carbon|null $expires_at
 * @property Carbon $requested_at
 * @property Carbon|null $decided_at
 */
class InvitationRequest extends Model
{
    /** Status, token and dates are internal and only set via forceFill. */
    protected $fillable = ['first_name', 'last_name', 'email', 'phone', 'message'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'status' => InvitationStatus::class,
            'expires_at' => 'datetime',
            'requested_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function hasValidInvitation(): bool
    {
        return $this->status === InvitationStatus::Invited && $this->expires_at?->isFuture() === true;
    }
}
