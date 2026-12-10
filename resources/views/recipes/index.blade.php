@extends('layouts.app')

@section('title', 'Resep Menu')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="bi bi-journal-text"></i> Resep Menu</h2>
        <p class="text-muted mb-0">Atur bahan stok yang digunakan untuk setiap menu.</p>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-list-ul"></i> Daftar Menu</span>
        <span class="badge bg-light text-dark">Total: {{ $menus->total() }}</span>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('recipes.index') }}" class="row g-2 mb-3">
            <div class="col-md-8">
                <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Cari nama atau ID menu...">
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Cari</button>
                @if($search !== '')
                    <a href="{{ route('recipes.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x-circle"></i> Reset</a>
                @endif
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>ID Menu</th>
                        <th>Nama Menu</th>
                        <th>Harga</th>
                        <th>Jumlah Bahan</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($menus as $menu)
                        <tr>
                            <td><code>{{ $menu->MenuID }}</code></td>
                            <td class="fw-semibold">{{ $menu->Name }}</td>
                            <td>Rp {{ number_format($menu->Price, 0, ',', '.') }}</td>
                            <td>
                                @if($menu->recipes_count > 0)
                                    <span class="badge bg-success">{{ $menu->recipes_count }} bahan</span>
                                @else
                                    <span class="badge bg-secondary">Belum ada resep</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <a href="{{ route('recipes.edit', $menu->MenuID) }}" class="btn btn-sm btn-outline-warning">
                                    <i class="bi bi-pencil"></i> Edit Resep
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Belum ada menu.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($menus->hasPages())
            <div class="mt-3">{{ $menus->links() }}</div>
        @endif
    </div>
</div>
@endsection
