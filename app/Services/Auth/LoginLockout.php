<?php

// SPDX-FileCopyrightText: 2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Services\Auth;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Locks password login after repeated failures, per account and per IP address.
 *
 * The per-minute login throttle only slows a guessing attack down; this lock stops it
 * for a longer time. Failures are counted for any submitted e-mail address, known or
 * not, so the lock does not reveal which accounts exist.
 */
class LoginLockout
{
    /**
     * Seconds until login is possible again, or 0 when neither the account nor the IP is locked.
     */
    public function secondsRemaining(?string $email, ?string $ip): int
    {
        $seconds = 0;

        foreach (array_keys($this->limits($email, $ip)) as $key) {
            if (RateLimiter::tooManyAttempts($key.':lock', 1)) {
                $seconds = max($seconds, RateLimiter::availableIn($key.':lock'));
            }
        }

        return $seconds;
    }

    public function message(int $seconds): string
    {
        $minutes = (int) ceil($seconds / 60);

        return trans_choice('auth.lockout', $minutes, ['minutes' => $minutes]);
    }

    public function recordFailure(?string $email, ?string $ip): void
    {
        foreach ($this->limits($email, $ip) as $key => $maxAttempts) {
            RateLimiter::hit($key, $this->decaySeconds());

            // A separate lock key, so the lock lasts the full time from the failure that
            // triggered it, not just the rest of the counting window.
            if (RateLimiter::attempts($key) >= $maxAttempts) {
                RateLimiter::clear($key);
                RateLimiter::hit($key.':lock', $this->decaySeconds());
            }
        }
    }

    /**
     * Only the account counter is reset: clearing the IP counter would let anyone with
     * one valid account keep guessing other accounts from the same address.
     */
    public function clearAccount(?string $email): void
    {
        if (filled($email)) {
            RateLimiter::clear($this->accountKey($email));
            RateLimiter::clear($this->accountKey($email).':lock');
        }
    }

    /**
     * @return array<string, int> counter key => failed attempts that start a lock
     */
    private function limits(?string $email, ?string $ip): array
    {
        $limits = [];

        if (filled($email)) {
            $limits[$this->accountKey($email)] = max(1, (int) config('auth.lockout.max_attempts'));
        }

        if (filled($ip)) {
            $limits['login-lockout:ip:'.$ip] = max(1, (int) config('auth.lockout.ip_max_attempts'));
        }

        return $limits;
    }

    private function accountKey(string $email): string
    {
        return 'login-lockout:account:'.hash('sha256', Str::lower(trim($email)));
    }

    private function decaySeconds(): int
    {
        return max(1, (int) config('auth.lockout.decay_minutes')) * 60;
    }
}
