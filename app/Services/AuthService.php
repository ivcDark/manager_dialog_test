<?php

declare(strict_types=1);

namespace App\Services;

use App\DTO\LoginDTO;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class AuthService
{
    private const MAX_ATTEMPTS = 5;

    public function attempt(LoginDTO $credentials): bool
    {
        $key = $this->throttleKey($credentials->email);

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'email' => sprintf(
                    'Слишком много попыток входа. Повторите через %d сек.',
                    RateLimiter::availableIn($key),
                ),
            ]);
        }

        if (! Auth::attempt([
            'email' => $credentials->email,
            'password' => $credentials->password,
        ], $credentials->remember)) {
            RateLimiter::hit($key, 60);

            return false;
        }

        RateLimiter::clear($key);
        session()->regenerate();

        return true;
    }

    public function logout(): void
    {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();
    }

    private function throttleKey(string $email): string
    {
        return Str::transliterate(Str::lower($email)).'|'.request()->ip();
    }
}
