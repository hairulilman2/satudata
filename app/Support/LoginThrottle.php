<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

class LoginThrottle
{
    /**
     * Batas percobaan gagal dan durasi kunci (detik) per tahap.
     *
     * @var list<array{attempts: int, lock_seconds: int}>
     */
    private const TIERS = [
        ['attempts' => 5, 'lock_seconds' => 180],
        ['attempts' => 3, 'lock_seconds' => 300],
        ['attempts' => 1, 'lock_seconds' => 600],
    ];

    private const MEMORY_SECONDS = 86400;

    public static function lockedSeconds(string $email, ?string $ip): int
    {
        $lockedUntil = (int) Cache::get(self::key($email, $ip).':locked_until', 0);

        return max(0, $lockedUntil - now()->timestamp);
    }

    /**
     * Catat percobaan login yang gagal.
     *
     * @return int Durasi kunci dalam detik jika batas tercapai, 0 jika belum.
     */
    public static function hit(string $email, ?string $ip): int
    {
        $key = self::key($email, $ip);
        $tier = self::currentTier($key);
        $config = self::TIERS[$tier];

        $attempts = (int) Cache::get($key.':attempts', 0) + 1;

        if ($attempts < $config['attempts']) {
            Cache::put($key.':attempts', $attempts, now()->addSeconds(self::MEMORY_SECONDS));

            return 0;
        }

        $lockSeconds = $config['lock_seconds'];

        Cache::put(
            $key.':locked_until',
            now()->addSeconds($lockSeconds)->timestamp,
            now()->addSeconds(self::MEMORY_SECONDS)
        );
        Cache::put(
            $key.':tier',
            min($tier + 1, count(self::TIERS) - 1),
            now()->addSeconds(self::MEMORY_SECONDS)
        );
        Cache::forget($key.':attempts');

        return $lockSeconds;
    }

    public static function remainingAttempts(string $email, ?string $ip): int
    {
        $key = self::key($email, $ip);
        $tier = self::currentTier($key);
        $attempts = (int) Cache::get($key.':attempts', 0);

        return max(0, self::TIERS[$tier]['attempts'] - $attempts);
    }

    public static function clear(string $email, ?string $ip): void
    {
        $key = self::key($email, $ip);

        Cache::forget($key.':attempts');
        Cache::forget($key.':tier');
        Cache::forget($key.':locked_until');
    }

    private static function currentTier(string $key): int
    {
        $tier = (int) Cache::get($key.':tier', 0);

        return max(0, min($tier, count(self::TIERS) - 1));
    }

    private static function key(string $email, ?string $ip): string
    {
        return 'login-throttle:'.sha1(mb_strtolower(trim($email)).'|'.(string) $ip);
    }
}
