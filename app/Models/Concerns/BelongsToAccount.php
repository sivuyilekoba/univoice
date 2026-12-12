<?php

namespace App\Models\Concerns;

use App\Models\Account;
use App\Support\CurrentAccount;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Scopes tenant-owned models to the account of the current request.
 *
 * The scope is a no-op when no account is resolved (console commands, seeding,
 * cross-account reporting), so callers must rely on it for defence in depth
 * rather than as the only isolation mechanism.
 */
trait BelongsToAccount
{
    public static function bootBelongsToAccount(): void
    {
        static::addGlobalScope('account', function (Builder $builder): void {
            $account = CurrentAccount::get();

            if ($account !== null) {
                $builder->where(
                    $builder->getModel()->qualifyColumn('account_id'),
                    $account->getKey(),
                );
            }
        });

        static::creating(function (Model $model): void {
            if ($model->getAttribute('account_id') !== null) {
                return;
            }

            $account = CurrentAccount::get();

            if ($account !== null) {
                $model->setAttribute('account_id', $account->getKey());
            }
        });
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
