<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Http\Responses\LoginResponse;
use App\Http\Responses\TwoFactorLoginResponse;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;
use Laravel\Fortify\Fortify;

/** Integra autenticación estándar, vistas en español y restricciones de cuentas operativas. */
class FortifyServiceProvider extends ServiceProvider
{
    /** Sustituye solo respuestas necesarias para acreditar 2FA, sin reemplazar su algoritmo. */
    public function register(): void
    {
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
        $this->app->singleton(TwoFactorLoginResponseContract::class, TwoFactorLoginResponse::class);
    }

    /** Configura acciones, vistas y límites de acceso; el registro nunca concede permisos. */
    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::loginView('auth.login');
        Fortify::registerView('auth.register');
        Fortify::requestPasswordResetLinkView('auth.forgot-password');
        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', ['request' => $request]));
        Fortify::verifyEmailView('auth.verify-email');
        Fortify::confirmPasswordView('auth.confirm-password');
        Fortify::twoFactorChallengeView('auth.two-factor-challenge');

        Fortify::authenticateUsing(function (Request $request): ?User {
            $user = User::where('email', $request->string('email')->toString())->first();

            return $user && $user->isActive() && Hash::check($request->string('password')->toString(), $user->password)
                ? $user : null;
        });

        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by('login:'.$request->input('email').'|'.$request->ip()),
            Limit::perMinute(30)->by('login-ip:'.$request->ip()),
        ]);
        RateLimiter::for('two-factor', fn (Request $request) => Limit::perMinute(5)
            ->by('two-factor:'.$request->session()->get('login.id').'|'.$request->ip()));
    }
}
