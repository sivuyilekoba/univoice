<?php

namespace App\Support;

use App\Models\Account;
use Closure;

/**
 * Holds the account resolved for the current request.
 *
 * Kept in memory rather than the container so that queued jobs and console
 * commands start with no account, and long-running workers cannot leak one
 * request's account into the next.
 */
class CurrentAccount
{
    protected static ?Account $account = null;

    public static function set(?Account $account): void
    {
        static::$account = $account;
    }

    public static function get(): ?Account
    {
        return static::$account;
    }

    public static function id(): ?int
    {
        return static::$account?->getKey();
    }

    public static function forget(): void
    {
        static::$account = null;
    }

    /**
     * Run a callback with the given account resolved, always restoring the
     * previous value. Useful for seeders, tests and multi-account commands.
     */
    public static function run(Account $account, Closure $callback): mixed
    {
        $previous = static::$account;
        static::$account = $account;

        try {
            return $callback();
        } finally {
            static::$account = $previous;
        }
    }
}
