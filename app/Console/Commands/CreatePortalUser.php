<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\PortalAccess;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CreatePortalUser extends Command
{
    protected $signature = 'app:create-user';

    protected $description = 'Buat akun admin atau operator portal';

    public function handle(): int
    {
        $name = $this->ask('Nama pengguna');
        $email = $this->ask('Email');
        $role = $this->choice('Peran akun', ['admin', 'operator'], 'operator');
        $password = $this->secret('Kata sandi (minimal 12 karakter)');
        $passwordConfirmation = $this->secret('Ulangi kata sandi');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in(['admin', 'operator'])],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = new User([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
        ]);
        $user->role = $role;
        $user->save();

        $this->info("Akun {$role} berhasil dibuat.");

        if (! PortalAccess::allows($email)) {
            $this->warn('Email ini belum ada di daftar akses portal (PORTAL_ALLOWED_EMAILS), akun tidak bisa login sampai emailnya ditambahkan.');
        }

        return self::SUCCESS;
    }
}
