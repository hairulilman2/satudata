<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {

        $admin = User::query()->firstOrNew([
            'email' => 'admin@satudata.com',
        ]);

        $admin->forceFill([
            'name' => 'Admin Satudata',
            'password' => 'password12',
            'role' => 'admin',
        ])->save();
    }
}
