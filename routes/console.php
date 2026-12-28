<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('store:admin', function () {
    if (\App\Models\User::where('email', 'admin@store.local')->exists()) {
        $this->error('The designated store administrator already exists. No account was changed.');
        return 1;
    }
    $password = $this->secret('Choose a new admin password (at least 12 characters)');
    if (!is_string($password) || strlen($password) < 12 || $password !== $this->secret('Confirm password')) {
        $this->error('Password confirmation failed or password too short.');
        return 1;
    }
    $user = new \App\Models\User(['name' => 'Store administrator', 'email' => 'admin@store.local', 'password' => $password]);
    $user->is_admin = true;
    $user->save();
    $this->info('Store administrator created.');
    return 0;
})->purpose('Provision the designated admin on a newly migrated database');
