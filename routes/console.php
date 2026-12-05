<?php

use App\Models\User;
use App\Services\AttemptService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('exams:expire', function (AttemptService $service) {
    $service->expire();
})->purpose('Selesaikan ujian yang telah mencapai batas waktu.');

Schedule::command('exams:expire')->everyMinute()->withoutOverlapping();

Artisan::command('exams:admin {email} {--name=Admin AQIEDU}', function () {
    $email = $this->argument('email');
    $name = $this->option('name');
    $password = $this->secret('Kata sandi admin baru');
    $validation = validator(compact('email', 'name', 'password'), [
        'email' => 'required|email|max:254|unique:users,email',
        'name' => 'required|string|max:120',
        'password' => ['required', 'string', 'min:12', function ($attribute, $value, $fail) {
            if (strlen($value) > 72) {
                $fail('Kata sandi maksimum 72 byte.');
            }
        }],
    ]);
    if ($validation->fails()) {
        foreach ($validation->errors()->all() as $message) {
            $this->error($message);
        }

        return 1;
    }
    User::create(compact('email', 'name', 'password'));
    $this->info('Akun admin dibuat.');

    return 0;
})->purpose('Buat akun guru atau admin dengan kata sandi yang diisi secara interaktif.');
