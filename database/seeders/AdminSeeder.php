<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('admin.password');

        if (! filled($password)) {
            throw new RuntimeException(
                'ADMIN_PASSWORD belum diatur. Tambahkan ADMIN_PASSWORD pada file .env sebelum menjalankan seeder.'
            );
        }

        User::updateOrCreate(
            ['email' => config('admin.email')],
            [
                'name' => config('admin.name'),
                // Model User menggunakan cast hashed untuk mengamankan password.
                'password' => $password,
                'role' => 'admin',
            ]
        );
    }
}
