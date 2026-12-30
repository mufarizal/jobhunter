<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'password' => ['required', 'string'],
        ]);

        $throttleKey = 'jobhunter-login|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => __('Terjadi terlalu banyak percobaan. Silakan coba lagi dalam :seconds detik.', ['seconds' => $seconds]),
            ]);
        }

        $configuredPassword = (string) config('auth.jobhunter.password');

        if ($configuredPassword === '' || ! hash_equals($configuredPassword, $credentials['password'])) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'password' => __('Kata sandi yang diberikan tidak sesuai.'),
            ]);
        }

        $user = User::firstOrCreate(
            ['email' => (string) config('auth.jobhunter.email')],
            [
                'name' => (string) config('auth.jobhunter.name'),
                'password' => Hash::make($configuredPassword),
            ],
        );

        Auth::login($user, $request->boolean('remember'));
        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
