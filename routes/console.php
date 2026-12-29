<?php

use App\Models\User;
use App\Support\DemoWorld;
use App\Support\Guest;
use App\Support\Reminders;
use App\Support\SampleDoctors;
use App\Support\SecondKey;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

// The only way to make an admin: php artisan admin:create you@example.com
Artisan::command('admin:create {email}', function (string $email) {
    $data = [
        'email' => $email,
        'name' => $this->ask('Name'),
        'password' => $this->secret('Password (12 or more, letters and numbers)'),
    ];

    $check = Validator::make($data, [
        'email' => ['required', 'email', 'unique:users'],
        'name' => ['required', 'max:80'],
        'password' => ['required', Password::min(12)->letters()->numbers()],
    ]);

    if ($check->fails()) {
        $this->error($check->errors()->first());

        return 1;
    }

    $admin = new User($data);
    $admin->forceFill(['role' => 'admin'])->save();
    $this->info('Admin ready. Log in at '.route('login'));
})->purpose('Make the admin account');

// The phone with the codes is lost or new: the next log in asks for a new one.
Artisan::command('admin:key {email}', function (string $email) {
    $admin = User::where('email', mb_strtolower($email))->where('role', 'admin')->first();
    $admin && SecondKey::remove($admin);
    $this->info($admin ? 'The phone is disconnected' : 'There is no admin with this email');
})->purpose('Disconnect the phone of an admin');

Artisan::command('guests:clean', function () {
    $this->info(Guest::clean().' guests removed');
})->purpose('Remove what guests without an account have written, when nobody has used it since yesterday');

Artisan::command('doctors:sample', function () {
    config('app.sample_doctors') ? SampleDoctors::add() : SampleDoctors::remove();
    $this->info(config('app.sample_doctors') ? 'The sample doctors are there' : 'No sample doctors');
})->purpose('Add the invented doctors, or remove them with their answers when SAMPLE_DOCTORS=false');

Artisan::command('demo:clean', function () {
    $this->info(DemoWorld::clean().' old practice accounts removed');
})->purpose('Remove practice rooms older than a day');

Artisan::command('reminders:send', function () {
    // From the last run until now, so that no minute is lost when the server was busy.
    $now = now();
    $last = Cache::get('reminders:last', $now->copy()->subMinute());
    Cache::put('reminders:last', $now, $now->copy()->addHour());
    $this->info(Reminders::send($last->max($now->copy()->subMinutes(10)), $now).' phones reminded');
})->purpose('Remind of medicines and of measuring again');

Schedule::command('demo:clean')->hourly();
Schedule::command('guests:clean')->hourly();
Schedule::command('reminders:send')->everyMinute()->withoutOverlapping(5);
Schedule::command('cache:clear')->weekly();                 // the counters of the rate limits are small files, old ones would stay for ever
