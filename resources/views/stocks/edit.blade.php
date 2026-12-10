@extends('layouts.app')

@section('title', 'Edit Bahan Stok')

@section('content')
<div class="mb-4">
    <h2 class="mb-1"><i class="bi bi-pencil-square"></i> Edit Bahan Stok</h2>
    <p class="text-muted mb-0">Perbarui nama bahan, satuan, atau batas stok minimum.</p>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-pencil"></i> Form Bahan Stok</div>
    <div class="card-body">
        <form action="{{ route('stocks.update', $stock->StockID) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">ID Bahan</label>
                    <input type="text" value="{{ $stock->StockID }}" class="form-control" disabled>
                </div>

                <div class="col-md-3">
                    <label for="name" class="form-label">Nama Bahan</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $stock->Name) }}" class="form-control @error('name') is-invalid @enderror" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-3">
                    <label for="unit" class="form-label">Satuan</label>
                    <input id="unit" type="text" name="unit" value="{{ old('unit', $stock->Unit) }}" class="form-control @error('unit') is-invalid @enderror" required>
                    @error('unit')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-3">
                    <label for="min_stock" class="form-label">Stok Minimum</label>
                    <input id="min_stock" type="number" step="0.01" min="0" name="min_stock" value="{{ old('min_stock', $stock->MinStock) }}" class="form-control @error('min_stock') is-invalid @enderror" required>
                    @error('min_stock')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <a href="{{ route('stocks.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
