@extends('layouts.app')

@section('title', 'Data Karyawan')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="bi bi-person-badge"></i> Data Karyawan</h2>
        <p class="text-muted mb-0">Kelola akun pengguna beserta role admin atau kasir.</p>
    </div>
    <a href="{{ route('users.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-circle"></i> Tambah Karyawan
    </a>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-list-ul"></i> Daftar Akun</span>
        <span class="badge bg-light text-dark">Total: {{ $users->total() }}</span>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('users.index') }}" class="row g-2 mb-3">
            <div class="col-md-8">
                <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Cari nama, email, atau role...">
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Cari</button>
                @if($search !== '')
                    <a href="{{ route('users.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x-circle"></i> Reset</a>
                @endif
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Nomor Telepon</th>
                        <th>Role</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        <tr>
                            <td><code>{{ $user->UserID }}</code></td>
                            <td class="fw-semibold">{{ $user->name }}</td>
                            <td>{{ $user->Email ?? '-' }}</td>
                            <td>{{ $user->PhoneNumber ?? '-' }}</td>
                            <td>
                                @if($user->isAdmin())
                                    <span class="badge bg-danger">Admin</span>
                                @elseif($user->isStockist())
                                    <span class="badge bg-warning text-dark">Stockist</span>
                                @else
                                    <span class="badge bg-primary">Kasir</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <a href="{{ route('users.edit', $user->UserID) }}" class="btn btn-sm btn-outline-warning">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                @if(auth()->id() !== $user->UserID)
                                    <form action="{{ route('users.destroy', $user->UserID) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus akun karyawan ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada akun karyawan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
            <div class="mt-3">{{ $users->links() }}</div>
        @endif
    </div>
</div>
@endsection
