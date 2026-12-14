<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Providers;

use App\Actions\Fortify\ResetUserPassword;
use App\Http\Requests\Auth\PasswordLoginRequest;
use App\Models\User;
use App\Services\Auth\LoginLockout;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Support\Timebox;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;
use Laravel\Fortify\Contracts\PasswordResetResponse as PasswordResetResponseContract;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Requests\LoginRequest;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Register JSON response classes for headless SPA
        $this->app->singleton(LoginResponseContract::class, JsonLoginResponse::class);
        $this->app->singleton(LogoutResponseContract::class, JsonLogoutResponse::class);
        $this->app->singleton(PasswordResetResponseContract::class, JsonPasswordResetResponse::class);
        $this->app->bind(LoginRequest::class, PasswordLoginRequest::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        // The JSON login has no second-factor step, so it must not open a session for
        // users who need one. They sign in through the admin login instead.
        // The timebox keeps unknown e-mail addresses from answering faster, as the
        // default guard attempt does.
        Fortify::authenticateUsing(fn (Request $request): ?User => app(Timebox::class)->call(function () use ($request): ?User {
            $lockout = app(LoginLockout::class);
            $seconds = $lockout->secondsRemaining((string) $request->input(Fortify::username()), $request->ip());

            if ($seconds > 0) {
                throw ValidationException::withMessages([
                    Fortify::username() => $lockout->message($seconds),
                ])->status(429);
            }

            $user = User::where(Fortify::username(), $request->input(Fortify::username()))->first();

            if (! $user || ! Hash::check((string) $request->input('password'), $user->password)) {
                return null;
            }

            if ($user->hasTwoFactorAuthentication() || $user->requiresTwoFactorAuthentication()) {
                throw ValidationException::withMessages([
                    Fortify::username() => __('auth.two_factor_admin_login_required'),
                ]);
            }

            return $user;
        }, (int) config('auth.timebox_duration', 200000)));

        // Both the API login and the admin login fire these events, so one place counts
        // failures for both.
        Event::listen(Failed::class, function (Failed $event): void {
            $email = $event->credentials[Fortify::username()] ?? null;
            app(LoginLockout::class)->recordFailure(is_string($email) ? $email : null, request()->ip());
        });
        Event::listen(Login::class, function (Login $event): void {
            app(LoginLockout::class)->clearAccount($event->user->{Fortify::username()} ?? null);
        });
        // A new password (reset link, profile, or set by an admin) lifts the lock, so
        // someone holding an account locked with wrong passwords can be stopped.
        User::updated(function (User $user): void {
            if ($user->wasChanged('password')) {
                app(LoginLockout::class)->clearAccount($user->email);
            }
        });

        // Rate limiter for login endpoint
        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });
    }
}

/**
 * JSON response for successful login.
 */
class JsonLoginResponse implements LoginResponseContract
{
    public function toResponse($request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'message' => __('auth.login_success'),
            'user' => [
                'id' => $user->id,
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'email' => $user->email,
                'locale' => $user->locale,
                'email_verified_at' => $user->email_verified_at,
            ],
        ]);
    }
}

/**
 * JSON response for successful logout.
 */
class JsonLogoutResponse implements LogoutResponseContract
{
    public function toResponse($request): JsonResponse
    {
        return response()->json([
            'message' => __('auth.logout_success'),
        ]);
    }
}

/**
 * JSON response for successful password reset.
 */
class JsonPasswordResetResponse implements PasswordResetResponseContract
{
    public function toResponse($request): JsonResponse
    {
        return response()->json([
            'message' => __('passwords.reset'),
        ]);
    }
}
