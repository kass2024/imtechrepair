<?php

namespace App\Providers;

use App\Actions\CreateAccount;
use App\Actions\ResetAccountPassword;
use App\Models\Page;
use App\Models\User;
use App\Services\CartService;
use App\Support\StoreSettings;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(StoreSettings::class);
        // Inventory reservations and foreign keys require transactional tables.
        $this->app['config']->set([
            'database.connections.mysql.engine' => 'InnoDB',
            'database.connections.mariadb.engine' => 'InnoDB',
        ]);
    }

    public function boot(): void
    {
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }
        Fortify::createUsersUsing(CreateAccount::class);
        Fortify::resetUserPasswordsUsing(ResetAccountPassword::class);
        Fortify::loginView(fn () => view('account.auth', ['screen' => 'login']));
        Fortify::registerView(fn () => view('account.auth', ['screen' => 'register']));
        Fortify::requestPasswordResetLinkView(fn () => view('account.auth', ['screen' => 'forgot']));
        Fortify::resetPasswordView(fn (Request $request) => view('account.auth', ['screen' => 'reset', 'request' => $request]));
        Fortify::verifyEmailView(fn () => view('account.auth', ['screen' => 'verify']));
        Fortify::confirmPasswordView(fn () => view('account.auth', ['screen' => 'confirm']));
        Fortify::twoFactorChallengeView(fn () => view('account.auth', ['screen' => 'challenge']));
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(8)->by(Str::lower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perMinute(40)->by($request->ip()),
        ]);
        RateLimiter::for('store-chat', fn (Request $request) => [
            Limit::perMinute(5)->by('minute:'.$request->ip())->response(fn () => response()->json(['message' => 'Please wait a minute before sending another message.'], 429)),
            Limit::perHour(20)->by('hour:'.$request->ip())->response(fn () => response()->json(['message' => 'The chat limit has been reached. You can contact the store instead.'], 429)),
        ]);
        RateLimiter::for('two-factor', fn (Request $request) => Limit::perMinute(5)->by($request->session()->get('login.id') ?: $request->ip()));
        foreach (StoreSettings::PERMISSIONS as $permission) {
            Gate::define($permission, fn (User $user) => ($permission !== 'users' || ! config('store.single_owner'))
                && $user->hasPermission($permission));
        }
        View::composer('layouts.store', function ($view) {
            $request = request();
            $view->with('cartCount', array_sum($request->hasSession() ? app(CartService::class)->items($request) : []))
                ->with('footerPages', Page::where('published', true)->orderBy('id')->get(['title', 'slug']));
        });
    }
}
