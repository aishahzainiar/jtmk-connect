<?php

namespace App\Models;

use App\Enums\Role;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $email
 * @property Role $role
 * @property int|null $staff_id
 * @property string $token_hash
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $accepted_at
 * @property CarbonImmutable|null $revoked_at
 * @property int $invited_by
 * @property-read Staff|null $staff
 * @property-read User $inviter
 */
#[Fillable(['email', 'role', 'staff_id', 'token_hash', 'expires_at', 'invited_by'])]
#[Hidden(['token_hash'])]
class Invitation extends Model
{
    public const int VALID_HOURS = 72;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'expires_at' => 'immutable_datetime',
            'accepted_at' => 'immutable_datetime',
            'revoked_at' => 'immutable_datetime',
        ];
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * The roles this user may give to a new account.
     *
     * @return list<Role>
     */
    public static function rolesFor(User $user): array
    {
        return array_values(array_filter(
            [Role::Staff, Role::Admin, Role::SuperAdmin],
            fn (Role $role): bool => $user->can('create', [self::class, $role]),
        ));
    }

    /** @return BelongsTo<Staff, $this> */
    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    /** @return BelongsTo<User, $this> */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by')->withTrashed();
    }

    public function isWaiting(): bool
    {
        return $this->accepted_at === null && $this->revoked_at === null;
    }

    /**
     * Neither used nor cancelled. May have expired, in which case it can be sent again.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function waiting(Builder $query): void
    {
        $query->whereNull('accepted_at')->whereNull('revoked_at');
    }

    /**
     * The link still works.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNull('accepted_at')->whereNull('revoked_at')->where('expires_at', '>', now());
    }
}
