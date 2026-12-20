<?php

namespace App\Services\Auth;

use App\Enums\AccountRole;
use App\Enums\Availability;
use App\Models\Account;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as SocialiteUser;

class GoogleDemoLogin
{
    /**
     * Google sign-in stays paused until it is enabled and both OAuth
     * credentials exist.
     */
    public function configured(): bool
    {
        return (bool) config('services.google.enabled', false)
            && filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'));
    }

    /**
     * Resolve the seeded workspace that demo visitors join.
     */
    public function resolveAccount(): ?Account
    {
        $slug = config('services.google.demo_account_slug');

        if (! is_string($slug) || trim($slug) === '') {
            return null;
        }

        return Account::query()->where('slug', trim($slug))->first();
    }

    /**
     * Find or provision the demo user for a Google identity and attach them to
     * the demo workspace as an administrator. Existing roles are preserved.
     */
    public function resolveUser(Account $account, SocialiteUser $googleUser): ?User
    {
        $email = $googleUser->getEmail();

        if (! is_string($email) || trim($email) === '') {
            return null;
        }

        $email = Str::lower(trim($email));
        $verifiedAt = Carbon::now();

        return DB::transaction(function () use ($account, $email, $googleUser, $verifiedAt): User {
            $user = User::query()->where('email', $email)->first();

            if ($user === null) {
                $user = new User([
                    'name' => $this->displayName($googleUser, $email),
                    'email' => $email,
                    'password' => Str::password(32),
                    'availability' => Availability::Offline,
                ]);
                $user->email_verified_at = $verifiedAt;
                $user->save();
            } elseif ($user->email_verified_at === null) {
                $user->forceFill(['email_verified_at' => $verifiedAt])->save();
            }

            $account->addMember($user, AccountRole::Administrator);

            return $user;
        });
    }

    private function displayName(SocialiteUser $googleUser, string $email): string
    {
        $name = $googleUser->getName();

        if (is_string($name) && trim($name) !== '') {
            return trim($name);
        }

        return Str::before($email, '@');
    }
}
