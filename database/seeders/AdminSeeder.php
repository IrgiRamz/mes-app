<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Akun utama aplikasi. Password default hanya berlaku di luar production.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $config = config('app-seed.admin');

        $user = User::where('email', $config['email'])->first();

        if (! $user) {
            $password = $config['password'] ?: (app()->isProduction() ? null : 'admin123!');

            if ($password === null) {
                throw new RuntimeException('Isi ADMIN_PASSWORD di .env sebelum menjalankan seeder di production.');
            }

            $user = User::create([
                'name' => $config['name'],
                'email' => $config['email'],
                'password' => $password,
            ]);
        }

        $user->assignRole(RoleName::Admin->value);
    }
}
