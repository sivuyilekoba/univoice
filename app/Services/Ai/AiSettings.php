<?php

namespace App\Services\Ai;

use App\Models\Account;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Reads and writes the workspace AI provider credentials stored in the
 * account's existing `settings` JSON column under the `ai` key.
 */
class AiSettings
{
    public function isConfigured(Account $account): bool
    {
        return $this->apiKey($account) !== null;
    }

    public function apiKey(Account $account): ?string
    {
        $encrypted = data_get($this->settings($account), 'ai.api_key');

        if (! is_string($encrypted) || $encrypted === '') {
            return null;
        }

        try {
            $key = Crypt::decryptString($encrypted);
        } catch (DecryptException) {
            return null;
        }

        return trim($key) === '' ? null : $key;
    }

    /**
     * The masked hint shown to administrators: only the last four characters.
     */
    public function hint(Account $account): ?string
    {
        $key = $this->apiKey($account);

        return $key === null ? null : substr($key, -4);
    }

    public function store(Account $account, string $apiKey): void
    {
        $key = trim($apiKey);
        $settings = $this->settings($account);

        $settings['ai'] = [
            'api_key' => Crypt::encryptString($key),
            'hint' => substr($key, -4),
            'updated_at' => now()->toIso8601String(),
        ];

        $account->forceFill(['settings' => $settings])->save();
    }

    public function forget(Account $account): void
    {
        $settings = $this->settings($account);

        unset($settings['ai']);

        $account->forceFill(['settings' => $settings])->save();
    }

    /**
     * @return array<string, mixed>
     */
    protected function settings(Account $account): array
    {
        $settings = $account->getAttribute('settings');

        return is_array($settings) ? $settings : [];
    }
}
