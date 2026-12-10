<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));

        $users = User::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($where) use ($search) {
                    $where->where('Name', 'like', '%' . $search . '%')
                        ->orWhere('Email', 'like', '%' . $search . '%')
                        ->orWhere('Role', 'like', '%' . $search . '%');
                });
            })
            ->orderBy('Name')
            ->paginate(20)
            ->appends(['search' => $search]);

        return view('users.index', compact('users', 'search'));
    }

    public function create()
    {
        return view('users.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:Users,Email'],
            'phone_number' => ['required', 'numeric', 'digits_between:8,15'],
            'role' => ['required', 'in:admin,kasir,stockist'],
            'password' => ['required', 'string', 'min:6'],
        ], [
            'name.required' => 'Nama karyawan wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
            'phone_number.required' => 'Nomor telepon wajib diisi.',
            'role.required' => 'Role wajib dipilih.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
        ]);

        User::create([
            'UserID' => $this->generateUserId(),
            'Name' => $validated['name'],
            'Email' => $validated['email'],
            'Password' => Hash::make($validated['password']),
            'PhoneNumber' => $validated['phone_number'],
            'Role' => $validated['role'],
        ]);

        return redirect()->route('users.index')
            ->with('success', 'Akun karyawan berhasil ditambahkan.');
    }

    public function edit(string $id)
    {
        $user = User::findOrFail($id);
        return view('users.edit', compact('user'));
    }

    public function update(Request $request, string $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:Users,Email,' . $id . ',UserID'],
            'phone_number' => ['required', 'numeric', 'digits_between:8,15'],
            'role' => ['required', 'in:admin,kasir,stockist'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $data = [
            'Name' => $validated['name'],
            'Email' => $validated['email'],
            'PhoneNumber' => $validated['phone_number'],
            'Role' => $validated['role'],
        ];

        if (!empty($validated['password'])) {
            $data['Password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return redirect()->route('users.index')
            ->with('success', 'Akun karyawan berhasil diperbarui.');
    }

    public function destroy(string $id)
    {
        if (auth()->id() === $id) {
            return back()->with('error', 'Akun yang sedang digunakan tidak dapat dihapus.');
        }

        $user = User::findOrFail($id);

        if ($user->transactions()->exists() || $user->expenses()->exists()) {
            return back()->with('error', 'Akun tidak dapat dihapus karena masih memiliki transaksi atau pengeluaran.');
        }

        $user->delete();

        return redirect()->route('users.index')
            ->with('success', 'Akun karyawan berhasil dihapus.');
    }

    private function generateUserId(): string
    {
        do {
            $id = 'USR' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 7));
        } while (User::whereKey($id)->exists());

        return $id;
    }
}
