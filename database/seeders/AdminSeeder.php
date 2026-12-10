<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@topup.test');
        $password = env('ADMIN_PASSWORD');

        if (! filled($password)) {
            throw new RuntimeException(
                'ADMIN_PASSWORD belum diatur. Tambahkan ADMIN_PASSWORD pada file .env sebelum menjalankan seeder.'
            );
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => env('ADMIN_NAME', 'Administrator'),
                // Model User menggunakan cast hashed untuk mengamankan password.
                'password' => $password,
                'role' => 'admin',
            ]
        );
    }
}
