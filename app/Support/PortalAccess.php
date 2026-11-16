<?php

namespace App\Support;

use App\Models\User;

class PortalAccess
{
    /**
     * Apakah daftar akses sudah diisi di config portal.
     */
    public static function isConfigured(): bool
    {
        return static::allowedEntries() !== [];
    }

    /**
     * Cek apakah email tertentu sudah diberi akses ke portal.
     */
    public static function allows(?string $email): bool
    {
        $entries = static::allowedEntries();
        $email = mb_strtolower(trim((string) $email));

        if ($email === '' || $entries === []) {
            return false;
        }

        foreach ($entries as $entry) {
            if (str_starts_with($entry, '@')) {
                if (str_ends_with($email, $entry)) {
                    return true;
                }

                continue;
            }

            if ($entry === $email) {
                return true;
            }

            if (str_contains($entry, '*') && fnmatch($entry, $email)) {
                return true;
            }
        }

        return false;
    }

    public static function allowsUser(?User $user): bool
    {
        if ($user === null || ! $user->is_active) {
            return false;
        }

        if (static::allowedEntries() === []) {
            return false;
        }

        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role === 'operator' && $user->organization()->exists()) {
            return true;
        }

        return static::allows($user->email);
    }

    public static function allowsUserForLogin(?User $user): bool
    {
        if ($user === null || ! $user->is_active) {
            return false;
        }

        if (static::allowedEntries() === []) {
            return false;
        }

        if ($user->role === 'operator' && $user->organization()->exists()) {
            return true;
        }

        return static::allows($user->email);
    }

    /**
     * Daftar email/domain yang diizinkan, sudah dinormalisasi.
     *
     * @return list<string>
     */
    protected static function allowedEntries(): array
    {
        return config('portal.allowed_emails', []);
    }
}
