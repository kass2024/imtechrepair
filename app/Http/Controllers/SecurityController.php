<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;

class SecurityController
{
    public function show(Request $request)
    {
        return view('account.security', ['user' => $request->user()]);
    }

    public function change(Request $request, string $action, EnableTwoFactorAuthentication $enable, ConfirmTwoFactorAuthentication $confirm,
        DisableTwoFactorAuthentication $disable, GenerateNewRecoveryCodes $regenerate)
    {
        $request->validate(['password' => 'required|string|current_password']);
        $user = $request->user();
        match ($action) {
            'enable' => $user->two_factor_secret ? null : $enable($user),
            'confirm' => $confirm($user, $request->validate(['code' => 'required|digits:6'])['code']),
            'disable' => $disable($user),
            'recovery' => $user->two_factor_confirmed_at ? $regenerate($user) : null,
        };

        return back()->with('status', 'Security settings updated.');
    }
}
