<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = trim((string) config('neuro.admin_email'));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
            throw new RuntimeException('NEURO_ADMIN_EMAIL tidak valid.');
        }
        $existing = User::where('email', $email)->first();
        if ($existing) {
            if (!$existing->is_admin) {
                throw new RuntimeException('Email sudah dipakai akun non-admin. Pilih email lain.');
            }
            $this->command?->info('Admin sudah tersedia; kata sandi lama dipertahankan.');
            return;
        }
        $password = (string) config('neuro.admin_password');
        if (strlen($password) < 12 || strlen($password) > 72) {
            throw new RuntimeException('Isi NEURO_ADMIN_PASSWORD di .env (12–72 byte), lalu jalankan config:clear.');
        }
        $user = new User;
        $user->forceFill([
            'name' => 'Pengelola', 'email' => $email,
            'password' => Hash::make($password), 'is_admin' => true,
        ])->save();
        $this->command?->info('Akun admin berhasil dibuat.');
    }
}
