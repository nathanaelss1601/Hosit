@extends('layouts.app')

@section('title', 'Edit Resep Menu')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="bi bi-pencil-square"></i> Edit Resep: {{ $menu->Name }}</h2>
        <p class="text-muted mb-0">Isi bahan dan jumlah pemakaian untuk satu porsi menu.</p>
    </div>
    <a href="{{ route('recipes.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-list-check"></i> Komposisi Bahan</div>
    <div class="card-body">
        <form action="{{ route('recipes.update', $menu->MenuID) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="table-responsive">
                <table class="table align-middle" id="ingredients-table">
                    <thead>
                        <tr>
                            <th style="width: 55%">Bahan Stok</th>
                            <th>Jumlah per Porsi</th>
                            <th class="text-end">Hapus Baris</th>
                        </tr>
                    </thead>
                    <tbody id="ingredients-body">
                        @foreach($menu->recipes as $index => $recipe)
                            <tr class="ingredient-row">
                                <td>
                                    <select name="ingredients[{{ $index }}][stock_id]" class="form-select" required>
                                        <option value="">Pilih bahan</option>
                                        @foreach($stocks as $stock)
                                            <option value="{{ $stock->StockID }}" {{ $stock->StockID === $recipe->StockID ? 'selected' : '' }}>
                                                {{ $stock->Name }} ({{ $stock->Unit }})
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <input type="number" name="ingredients[{{ $index }}][quantity]" value="{{ $recipe->Quantity }}" step="0.01" min="0.01" class="form-control" required>
                                </td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-danger remove-row" title="Hapus dari baris form">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                    <form action="{{ route('recipes.destroy', $recipe->RecipeID) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus bahan ini dari resep?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger" title="Hapus permanen">
                                            <i class="bi bi-x-circle"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <button type="button" id="add-ingredient" class="btn btn-outline-primary">
                <i class="bi bi-plus-circle"></i> Tambah Bahan
            </button>

            <div class="mt-4 d-flex gap-2">
                <a href="{{ route('recipes.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save"></i> Simpan Resep
                </button>
            </div>
        </form>
    </div>
</div>

<template id="ingredient-template">
    <tr class="ingredient-row">
        <td>
            <select name="__NAME__[stock_id]" class="form-select" required>
                <option value="">Pilih bahan</option>
                @foreach($stocks as $stock)
                    <option value="{{ $stock->StockID }}">{{ $stock->Name }} ({{ $stock->Unit }})</option>
                @endforeach
            </select>
        </td>
        <td>
            <input type="number" name="__NAME__[quantity]" value="" step="0.01" min="0.01" class="form-control" placeholder="Contoh: 200" required>
        </td>
        <td class="text-end">
            <button type="button" class="btn btn-sm btn-outline-danger remove-row">
                <i class="bi bi-trash"></i>
            </button>
        </td>
    </tr>
</template>

@push('scripts')
<script>
(function () {
    const body = document.getElementById('ingredients-body');
    const template = document.getElementById('ingredient-template');
    const addButton = document.getElementById('add-ingredient');

    function nextIndex() {
        return body.querySelectorAll('.ingredient-row').length;
    }

    addButton.addEventListener('click', function () {
        const index = nextIndex();
        const html = template.innerHTML.replaceAll('__NAME__', 'ingredients[' + index + ']');
        body.insertAdjacentHTML('beforeend', html);
    });

    body.addEventListener('click', function (event) {
        const button = event.target.closest('.remove-row');
        if (button) {
            button.closest('.ingredient-row').remove();
        }
    });
})();
</script>
@endpush
@endsection
