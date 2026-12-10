@extends('layouts.app')

@section('title', 'Edit Karyawan')

@section('content')
<div class="mb-4">
    <h2 class="mb-1"><i class="bi bi-pencil-square"></i> Edit Karyawan</h2>
    <p class="text-muted mb-0">Perbarui data akun atau ubah role pengguna.</p>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-person-gear"></i> Form Akun Karyawan</div>
    <div class="card-body">
        <form action="{{ route('users.update', $user->UserID) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">ID Akun</label>
                    <input type="text" value="{{ $user->UserID }}" class="form-control" disabled>
                </div>

                <div class="col-md-3">
                    <label for="name" class="form-label">Nama</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $user->Name) }}" class="form-control @error('name') is-invalid @enderror" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-3">
                    <label for="email" class="form-label">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $user->Email) }}" class="form-control @error('email') is-invalid @enderror" required>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-3">
                    <label for="phone_number" class="form-label">Nomor Telepon</label>
                    <input id="phone_number" type="tel" name="phone_number" value="{{ old('phone_number', $user->PhoneNumber) }}" class="form-control @error('phone_number') is-invalid @enderror" required>
                    @error('phone_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label for="role" class="form-label">Role</label>
                    <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" required>
                        <option value="admin" {{ old('role', $user->Role) === 'admin' ? 'selected' : '' }}>Admin</option>
                        <option value="kasir" {{ old('role', $user->Role) === 'kasir' ? 'selected' : '' }}>Kasir</option>
                        <option value="stockist" {{ old('role', $user->Role) === 'stockist' ? 'selected' : '' }}>Stockist</option>
                    </select>
                    @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label for="password" class="form-label">Password Baru (opsional)</label>
                    <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" minlength="6" placeholder="Kosongkan jika tidak ingin mengganti">
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <a href="{{ route('users.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Kembali</a>
                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection
