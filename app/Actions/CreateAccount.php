<?php

namespace App\Actions;

use App\Models\User;
use App\Services\StoreNotifications;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateAccount implements CreatesNewUsers
{
    public function create(array $input): User
    {
        $data = Validator::make($input, ['name' => 'required|string|max:120',
            'email' => 'required|email:rfc|max:254|unique:users', 'password' => ['required', 'confirmed', Password::min(12)],
            'consent' => 'accepted'])->validate();
        $user = User::create($data);
        app(StoreNotifications::class)->send($user->email, 'Welcome', 'Your account is ready. You can now view your orders, bookings and saved items.', route('account'));

        return $user;
    }
}
