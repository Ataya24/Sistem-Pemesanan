<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $role = (string) $request->query('role', '');

        $query = User::query()
            ->leftJoin('customers as c', 'c.id', '=', 'users.customer_id')
            ->select('users.*', 'c.name as customer_name')
            ->with(['customer' => fn ($q) => $q->withCount('projects')]);

        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function ($q) use ($like) {
                $q->where('users.username', 'like', $like)
                    ->orWhere('users.email', 'like', $like)
                    ->orWhere('users.full_name', 'like', $like)
                    ->orWhere('c.name', 'like', $like);
            });
        }

        if (in_array($role, ['admin', 'user'], true)) {
            $query->where('users.role', $role);
        }

        $users = $query->orderBy('users.role')->orderBy('users.full_name')->paginate(10)->withQueryString();

        $counts = User::query()
            ->select('role', DB::raw('COUNT(*) as n'))
            ->groupBy('role')
            ->pluck('n', 'role')
            ->map(fn ($v) => (int) $v)
            ->all();

        return view('users.index', compact('users', 'counts', 'search', 'role'));
    }

    public function create(): View
    {
        $customers = Customer::query()->orderBy('name')->get(['id', 'name']);

        return view('users.create', compact('customers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $fullName = trim((string) $request->input('full_name', ''));
        $username = trim((string) $request->input('username', ''));
        $email = trim((string) $request->input('email', ''));
        $role = (string) $request->input('role', 'user');
        $customerId = (int) $request->input('customer_id', 0);
        $password = (string) $request->input('password', '');
        $confirm = (string) $request->input('confirm_password', '');

        $errors = [];
        if ($fullName === '') {
            $errors[] = 'Nama lengkap wajib diisi.';
        }
        if ($username === '') {
            $errors[] = 'Username wajib diisi.';
        } elseif (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
            $errors[] = 'Username hanya boleh huruf, angka, titik, garis bawah, atau strip (3-50 karakter).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password minimal 8 karakter.';
        }
        if ($password !== $confirm) {
            $errors[] = 'Konfirmasi password tidak cocok.';
        }
        if (!in_array($role, ['admin', 'user'], true)) {
            $errors[] = 'Role tidak valid.';
        }
        if ($role === 'user' && $customerId <= 0) {
            $errors[] = 'Pilih customer untuk akun user agar dapat melihat proyeknya.';
        }
        if ($customerId > 0 && !Customer::query()->where('id', $customerId)->exists()) {
            $errors[] = 'Customer yang dipilih tidak ditemukan.';
        }
        if (!$errors && User::query()->where('username', $username)->orWhere('email', $email)->exists()) {
            $errors[] = 'Username atau email sudah digunakan.';
        }

        if ($errors) {
            return back()->withErrors($errors)->withInput();
        }

        $user = User::create([
            'username'             => $username,
            'email'                => $email,
            'password'             => Hash::make($password),
            'full_name'            => $fullName,
            'role'                 => $role,
            'customer_id'          => $role === 'user' ? ($customerId ?: null) : null,
            'must_change_password' => true,
            'password_changed_at'  => now(),
        ]);

        log_activity('user_created', 'user', $user->id, ['username' => $username, 'role' => $role]);

        return redirect()->route('users.index')
            ->with('success', 'User "' . $fullName . '" berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        $customers = Customer::query()->orderBy('name')->get(['id', 'name']);
        $visible = $user->isUser() && $user->customer_id
            ? Project::query()->where('customer_id', $user->customer_id)->count()
            : null;

        return view('users.edit', compact('user', 'customers', 'visible'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $fullName = trim((string) $request->input('full_name', ''));
        $username = trim((string) $request->input('username', ''));
        $email = trim((string) $request->input('email', ''));
        $role = (string) $request->input('role', 'user');
        $customerId = (int) $request->input('customer_id', 0);
        $password = (string) $request->input('password', '');
        $confirm = (string) $request->input('confirm_password', '');
        $changingPassword = $password !== '' || $confirm !== '';

        $errors = [];
        if ($fullName === '') {
            $errors[] = 'Nama lengkap wajib diisi.';
        }
        if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
            $errors[] = 'Username hanya boleh huruf, angka, titik, garis bawah, atau strip (3-50 karakter).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        }
        if (!in_array($role, ['admin', 'user'], true)) {
            $errors[] = 'Role tidak valid.';
        }
        if ($changingPassword) {
            if (strlen($password) < 8) {
                $errors[] = 'Password baru minimal 8 karakter.';
            }
            if ($password !== $confirm) {
                $errors[] = 'Konfirmasi password tidak cocok.';
            }
        }
        if ($role === 'user' && $customerId <= 0) {
            $errors[] = 'Pilih customer untuk akun user.';
        }
        if ($role === 'user' && $customerId > 0 && !Customer::query()->where('id', $customerId)->exists()) {
            $errors[] = 'Customer yang dipilih tidak ditemukan.';
        }
        if ($user->id === $request->user()->id && $role !== 'admin') {
            $errors[] = 'Anda tidak dapat menurunkan role akun Anda sendiri.';
        }
        if (!$errors && User::query()
            ->where(fn ($q) => $q->where('username', $username)->orWhere('email', $email))
            ->where('id', '<>', $user->id)
            ->exists()) {
            $errors[] = 'Username atau email sudah dipakai akun lain.';
        }

        if ($errors) {
            return back()->withErrors($errors)->withInput();
        }

        $updates = [
            'username'    => $username,
            'email'       => $email,
            'full_name'   => $fullName,
            'role'        => $role,
            'customer_id' => $role === 'user' ? ($customerId ?: null) : null,
        ];

        $now = now();
        if ($changingPassword) {
            $updates['password'] = Hash::make($password);
            $updates['password_changed_at'] = $now;
            if ($user->id !== $request->user()->id) {
                $updates['must_change_password'] = true;
            }
        }

        $user->update($updates);

        if ($changingPassword && $user->id === $request->user()->id) {
            $request->session()->put('pw_stamp', $now->format('Y-m-d H:i:s'));
        }

        log_activity('user_updated', 'user', $user->id, [
            'username'         => $username,
            'role'             => $role,
            'password_changed' => $changingPassword,
        ]);

        return redirect()->route('users.index')->with('success', 'Data user berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return redirect()->route('users.index')
                ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($user->isAdmin() && User::query()->where('role', 'admin')->count() <= 1) {
            return redirect()->route('users.index')
                ->with('error', 'Tidak dapat menghapus admin terakhir.');
        }

        $username = $user->username;
        $fullName = $user->full_name;
        $id = $user->id;

        $user->delete();

        log_activity('user_deleted', 'user', $id, [
            'username'  => $username,
            'full_name' => $fullName,
        ]);

        return redirect()->route('users.index')
            ->with('success', 'User "' . $fullName . '" berhasil dihapus.');
    }
}
