<?php

use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use App\Services\Orders;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

Artisan::command('store:owner {email}', function () {
    $email = strtolower($this->argument('email'));
    $data = ['email' => $email, 'name' => $this->ask('Owner name'), 'password' => $this->secret('Owner password')];
    $validator = Validator::make($data, ['email' => 'required|email:rfc|max:254|unique:users',
        'name' => 'required|string|max:120', 'password' => ['required', Password::min(14)]]);
    if ($validator->fails()) {
        $this->error($validator->errors()->first());

        return 1;
    }
    $created = DB::transaction(function () use ($data) {
        $role = Role::where('name', 'Super Administrator')->lockForUpdate()->firstOrFail();
        if (config('store.single_owner') && User::has('roles')->exists()) {
            return false;
        }

        $user = User::create($data);
        $user->markEmailAsVerified();
        $user->roles()->attach($role);

        return true;
    }, 3);
    if (! $created) {
        $this->error('This store already has an owner account.');

        return 1;
    }
    $this->info('Owner account created. Sign in and enroll an authenticator.');

    return 0;
})->purpose('Create an owner login with a password entered privately');

Artisan::command('store:expire-reservations', function (Orders $orders) {
    Order::where('status', 'pending_payment')->where('reservation_expires_at', '<=', now())
        ->chunkById(50, function ($batch) use ($orders) {
            foreach ($batch as $order) {
                $orders->transition($order, 'cancelled', details: ['expired' => true]);
            }
        });
})->purpose('Release stock reserved by expired checkout orders');

Schedule::command('store:expire-reservations')->everyFiveMinutes()->withoutOverlapping(15);
Schedule::command('queue:work --stop-when-empty --max-time=30 --timeout=20 --tries=3')->everyFiveMinutes()
    ->withoutOverlapping(5)->runInBackground();
