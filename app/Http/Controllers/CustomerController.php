<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $editId = (int) $request->query('edit', 0);
        $editing = $editId > 0 ? Customer::query()->find($editId) : null;

        $customers = Customer::query()
            ->withCount(['projects', 'users'])
            ->with(['users' => fn ($q) => $q->orderBy('full_name')])
            ->orderBy('name')
            ->get();

        $unlinked = User::query()
            ->where('role', 'user')
            ->whereNull('customer_id')
            ->count();

        return view('customers.index', compact('customers', 'editing', 'unlinked'));
    }

    public function save(Request $request): RedirectResponse
    {
        $id = (int) $request->input('id', 0);
        $name = trim((string) $request->input('name', ''));
        $address = trim((string) $request->input('address', ''));
        $phone = trim((string) $request->input('phone', ''));
        $email = trim((string) $request->input('email', ''));

        $errors = [];
        if ($name === '') {
            $errors[] = 'Nama customer wajib diisi.';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        }
        if (!$errors && Customer::query()->where('name', $name)->where('id', '<>', $id)->exists()) {
            $errors[] = 'Customer dengan nama tersebut sudah ada.';
        }

        if ($errors) {
            return redirect()->route('customers.index', $id > 0 ? ['edit' => $id] : [])
                ->withErrors($errors)
                ->withInput();
        }

        if ($id > 0) {
            $customer = Customer::query()->findOrFail($id);
            $customer->update([
                'name'    => $name,
                'address' => $address ?: null,
                'phone'   => $phone ?: null,
                'email'   => $email ?: null,
            ]);
            log_activity('customer_updated', 'customer', $customer->id, ['name' => $name]);
            $msg = 'Data customer diperbarui.';
        } else {
            $customer = Customer::create([
                'name'    => $name,
                'address' => $address ?: null,
                'phone'   => $phone ?: null,
                'email'   => $email ?: null,
            ]);
            log_activity('customer_created', 'customer', $customer->id, ['name' => $name]);
            $msg = 'Customer baru berhasil ditambahkan.';
        }

        return redirect()->route('customers.index')->with('success', $msg);
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $used = $customer->projects()->count();
        if ($used > 0) {
            return redirect()->route('customers.index')
                ->with('error', "Customer \"{$customer->name}\" tidak dapat dihapus karena masih dipakai oleh {$used} proyek.");
        }

        $name = $customer->name;
        $id = $customer->id;

        DB::transaction(function () use ($customer) {
            User::query()->where('customer_id', $customer->id)->update(['customer_id' => null]);
            $customer->delete();
        });

        log_activity('customer_deleted', 'customer', $id, ['name' => $name]);

        return redirect()->route('customers.index')
            ->with('success', "Customer \"{$name}\" berhasil dihapus.");
    }
}
