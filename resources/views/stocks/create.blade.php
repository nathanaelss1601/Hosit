@extends('layouts.app')

@section('title', 'Tambah Bahan Stok')

@section('content')
<div class="mb-4">
    <h2 class="mb-1"><i class="bi bi-plus-circle"></i> Tambah Bahan Stok</h2>
    <p class="text-muted mb-0">Tambahkan bahan baku beserta batas stok minimum.</p>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-pencil-square"></i> Form Bahan Stok</div>
    <div class="card-body">
        <form action="{{ route('stocks.store') }}" method="POST">
            @csrf

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="name" class="form-label">Nama Bahan</label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-3">
                    <label for="unit" class="form-label">Satuan</label>
                    <input id="unit" type="text" name="unit" value="{{ old('unit') }}" class="form-control @error('unit') is-invalid @enderror" placeholder="kg, liter, pcs" required>
                    @error('unit')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-3">
                    <label for="min_stock" class="form-label">Stok Minimum</label>
                    <input id="min_stock" type="number" step="0.01" min="0" name="min_stock" value="{{ old('min_stock', 0) }}" class="form-control @error('min_stock') is-invalid @enderror" required>
                    @error('min_stock')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <a href="{{ route('stocks.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save"></i> Simpan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
