<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSessionFresh
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user) {
            $expected = $request->session()->get('pw_stamp');
            $actual = $user->password_changed_at ? $user->password_changed_at->format('Y-m-d H:i:s') : 'none';

            if ($expected !== null && $expected !== $actual) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')
                    ->with('error', 'Password akun Anda berubah. Silakan masuk kembali.');
            }

            if (
                $user->must_change_password
                && !$request->routeIs('profile.index', 'profile.password', 'logout')
            ) {
                return redirect()->to(route('profile.index') . '#keamanan')
                    ->with('warning', 'Anda wajib mengganti password akun terlebih dahulu sebelum melanjutkan.');
            }
        }

        return $next($request);
    }
}
