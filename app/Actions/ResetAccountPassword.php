<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ResetAccountPassword implements ResetsUserPasswords
{
    public function reset(User $user, array $input): void
    {
        $data = Validator::make($input, ['password' => ['required', 'confirmed', Password::min(12)]])->validate();
        $user->update(['password' => $data['password']]);
    }
}
