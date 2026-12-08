<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

        return view('owner.access');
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
}
