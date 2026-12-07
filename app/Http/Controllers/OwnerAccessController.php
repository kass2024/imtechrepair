<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use Laravel\Fortify\Http\Requests\LoginRequest;

class OwnerAccessController
{
    public function login(Request $request)
    {
        if ($request->user()?->roles()->exists()) {
            return redirect()->route('owner.dashboard');
        }

        $request->session()->forget('url.intended');

        return view('owner.access', [
            'setup' => false,
            'setupAvailable' => $this->isLocal($request) && ! User::has('roles')->exists(),
        ]);
    }

    public function authenticate(LoginRequest $request, AuthenticatedSessionController $fortify)
    {
        $guard = Auth::guard(config('fortify.guard'));
        $provider = $guard->getProvider();
        $previousQuery = $provider->getQueryCallback();
        $provider->withQuery(function ($query) use ($previousQuery) {
            if ($previousQuery !== null) {
                $previousQuery($query);
            }
            $query->whereHas('roles');
        });
        $request->session()->forget('login.id');
        $request->session()->put('url.intended', route('owner.dashboard'));

        try {
            return $fortify->store($request);
        } finally {
            $provider->withQuery($previousQuery);

            if (! $guard->check() && ! $request->session()->has('login.id')) {
                $request->session()->forget('url.intended');
            }
        }
    }

    public function setup(Request $request)
    {
        abort_unless($this->isLocal($request) && ! User::has('roles')->exists(), 404);

        return view('owner.access', ['setup' => true]);
    }

    public function create(Request $request)
    {
        abort_unless($this->isLocal($request) && ! User::has('roles')->exists(), 404);
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower($request->input('email'))]);
        }
        $credentials = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email:rfc|max:254|unique:users',
            'password' => ['required', 'confirmed', Password::min(14)->max(72)],
        ]);

        DB::transaction(function () use ($credentials) {
            $ownerRole = Role::where('name', 'Super Administrator')->lockForUpdate()->firstOrFail();
            abort_if(User::has('roles')->exists(), 404);
            $owner = User::create($credentials);
            $owner->markEmailAsVerified();
            $owner->roles()->attach($ownerRole);
        }, 3);

        return redirect()->route('owner.login')->with('status', 'Owner account created. Sign in to set up your authenticator.');
    }

    private function isLocal(Request $request): bool
    {
        return app()->environment('local')
            && in_array($request->getHost(), ['localhost', '127.0.0.1', '[::1]', '::1'], true)
            && in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true);
    }
}
