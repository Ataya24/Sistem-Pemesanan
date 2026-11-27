<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load('customer');

        return view('profile.index', [
            'user'     => $user,
            'customer' => $user->customer,
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $fullName = trim((string) $request->input('full_name', ''));
        $email = trim((string) $request->input('email', ''));

        $errors = [];
        if ($fullName === '') {
            $errors[] = 'Nama lengkap wajib diisi.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        }
        if (!$errors && User::query()->where('email', $email)->where('id', '<>', $user->id)->exists()) {
            $errors[] = 'Email sudah dipakai akun lain.';
        }

        if ($errors) {
            return back()->withErrors($errors)->withInput();
        }

        $user->update([
            'full_name' => $fullName,
            'email'     => $email,
        ]);

        log_activity('profile_updated', 'user', $user->id);

        return redirect()->route('profile.index')->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        $current = (string) $request->input('current_password', '');
        $new = (string) $request->input('password', '');
        $confirm = (string) $request->input('confirm_password', '');

        $errors = [];
        if (!Hash::check($current, $user->password)) {
            $errors[] = 'Password saat ini salah.';
        }
        if (strlen($new) < 8) {
            $errors[] = 'Password baru minimal 8 karakter.';
        }
        if ($new !== $confirm) {
            $errors[] = 'Konfirmasi password tidak cocok.';
        }

        if ($errors) {
            return back()->withErrors($errors);
        }

        $now = now();
        $user->forceFill([
            'password'             => Hash::make($new),
            'must_change_password' => false,
            'password_changed_at'  => $now,
        ])->save();

        $request->session()->put('pw_stamp', $now->format('Y-m-d H:i:s'));

        log_activity('password_changed', 'user', $user->id);

        return redirect()->route('profile.index')->with('success', 'Password berhasil diubah.');
    }
}
