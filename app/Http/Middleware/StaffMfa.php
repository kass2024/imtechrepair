<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class StaffMfa
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()?->roles()->exists(), 403);
        if (config('store.require_staff_mfa') && ! $request->user()->two_factor_confirmed_at) {
            return redirect()->route('account.security')->with('status', 'Set up two-factor authentication to open the owner dashboard.');
        }

        return $next($request);
    }
}
