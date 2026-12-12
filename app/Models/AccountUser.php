<?php

namespace App\Models;

use App\Enums\AccountRole;
use App\Enums\Availability;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $account_id
 * @property int $user_id
 * @property AccountRole $role
 * @property Availability $availability
 * @property-read User $user
 */
#[Fillable(['account_id', 'user_id', 'role', 'availability', 'inviter_id', 'active_at'])]
class AccountUser extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => AccountRole::class,
            'availability' => Availability::class,
            'active_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isAdministrator(): bool
    {
        return $this->role->isAdministrator();
    }
}
