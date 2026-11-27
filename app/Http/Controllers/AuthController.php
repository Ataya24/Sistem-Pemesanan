<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const LOGIN_MAX_ATTEMPTS = 5;
    private const LOGIN_DECAY_SECONDS = 60;

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $identifier = trim((string) $request->input('username', ''));
        $password = (string) $request->input('password', '');

        if ($identifier === '' || $password === '') {
            return back()
                ->withInput(['username' => $identifier])
                ->with('auth_error', 'Username dan password harus diisi.');
        }

        $throttleKey = Str::transliterate(Str::lower($identifier) . '|' . (string) ($request->ip() ?? 'unknown'));
        if (RateLimiter::tooManyAttempts($throttleKey, self::LOGIN_MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput(['username' => $identifier])
                ->with('auth_error', "Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik.");
        }

        $user = User::query()
            ->where('username', $identifier)
            ->orWhere('email', $identifier)
            ->first();

        if (!$user || !Hash::check($password, $user->password)) {
            RateLimiter::hit($throttleKey, self::LOGIN_DECAY_SECONDS);
            log_activity('login_failed', 'user', null, ['username' => $identifier]);

            return back()
                ->withInput(['username' => $identifier])
                ->with('auth_error', 'Username atau password salah.');
        }

        RateLimiter::clear($throttleKey);

        if (Hash::needsRehash($user->password)) {
            $user->forceFill(['password' => Hash::make($password)])->save();
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put(
            'pw_stamp',
            $user->password_changed_at ? $user->password_changed_at->format('Y-m-d H:i:s') : 'none'
        );

        log_activity('login', 'user', $user->id);

        if ($user->must_change_password) {
            return redirect()->to(route('profile.index') . '#keamanan')
                ->with('warning', 'Demi keamanan, silakan ubah password akun Anda terlebih dahulu.');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $userId = Auth::id();
        if ($userId) {
            log_activity('logout', 'user', $userId);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
