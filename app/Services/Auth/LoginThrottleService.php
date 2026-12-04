<?php

namespace App\Services\Auth;

use Illuminate\Support\Facades\Cache;

class LoginThrottleService
{
    private const WINDOW_HOURS = 1;

    /** @var array<int, int> */
    private const LOCK_SECONDS_BY_FAILURES = [
        5 => 60,
        8 => 300,
        12 => 900,
    ];

    public function accountKey(string $studentNumber, string $nationalId): string
    {
        return 'auth:fail:account:'.hash('sha256', $studentNumber.'|'.$nationalId);
    }

    public function ipKey(string $ip): string
    {
        return 'auth:fail:ip:'.hash('sha256', $ip);
    }

    public function lockedSeconds(string ...$keys): ?int
    {
        $remaining = null;

        foreach ($keys as $key) {
            $until = (int) Cache::get($key.':lock', 0);
            $seconds = $until - now()->getTimestamp();

            if ($seconds > 0) {
                $remaining = max($remaining ?? 0, $seconds);
            }
        }

        return $remaining;
    }

    public function fail(string ...$keys): void
    {
        foreach ($keys as $key) {
            Cache::add($key, 0, now()->addHours(self::WINDOW_HOURS));
            $failures = (int) Cache::increment($key);
            $lockSeconds = $this->lockSecondsFor($failures);

            if ($lockSeconds !== null) {
                Cache::put($key.':lock', now()->getTimestamp() + $lockSeconds, now()->addSeconds($lockSeconds));
            }
        }
    }

    public function clear(string ...$keys): void
    {
        foreach ($keys as $key) {
            Cache::forget($key);
            Cache::forget($key.':lock');
        }
    }

    private function lockSecondsFor(int $failures): ?int
    {
        $seconds = null;

        foreach (self::LOCK_SECONDS_BY_FAILURES as $threshold => $lockSeconds) {
            if ($failures >= $threshold) {
                $seconds = $lockSeconds;
            }
        }

        return $seconds;
    }
}
