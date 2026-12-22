<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('neuro:admin', function () {
    $email = trim((string) $this->ask('Email admin'));
    if (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>255) { $this->error('Email tidak valid.'); return 1; }
    $existing = \App\Models\User::where('email',$email)->first();
    if ($existing && !$this->confirm('Akun sudah ada. Jadikan admin dan ganti kata sandi?',false)) return 1;
    $password = (string) $this->secret('Kata sandi (minimal 12 karakter)');
    if (strlen($password)<12 || strlen($password)>72 || $password !== $this->secret('Ulangi kata sandi')) { $this->error('Kata sandi tidak valid atau tidak cocok (12–72 byte).'); return 1; }
    $user = $existing ?? new \App\Models\User;
    $user->forceFill(['name'=>$existing?->name ?? 'Pengelola','email'=>$email,'password'=>\Illuminate\Support\Facades\Hash::make($password),'is_admin'=>true])->save();
    $this->info('Admin siap. Buka /admin.');
    return 0;
})->purpose('Membuat atau memperbarui akun admin Neuro-Puzzle');
