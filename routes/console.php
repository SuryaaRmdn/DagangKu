<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('dagangku:admin {email}', function (string $email) {
    $user = \App\Models\User::where('email', $email)->first();
    if (! $user) {
        $this->error('Pengguna dengan email itu tidak ditemukan.');
        return 1;
    }
    $user->role = 'admin';
    $user->is_active = true;
    $user->save();
    $this->info("{$user->name} sekarang administrator.");
    return 0;
})->purpose('Jadikan akun tertentu sebagai administrator');
