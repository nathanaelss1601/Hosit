@extends('layouts.app')

@section('title', 'Manajemen Stok')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="bi bi-boxes"></i> Manajemen Stok</h2>
        <p class="text-muted mb-0">Kelola bahan, satuan, dan batas stok minimum.</p>
    </div>
    <a href="{{ route('stocks.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-circle"></i> Tambah Bahan
    </a>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="stat-card">
            <div class="label">Total Bahan</div>
            <div class="value" style="font-size: 1.7rem;">{{ $summary['total'] }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="label">Kritis pada Halaman Ini</div>
            <div class="value text-danger" style="font-size: 1.7rem;">{{ $summary['critical'] }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="label">Prediksi Stok</div>
            <div class="mt-2">
                <a href="{{ route('reports.stock-prediction') }}" class="btn btn-outline-primary">
                    <i class="bi bi-graph-up"></i> Buka Prediksi
                </a>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-list-ul"></i> Daftar Stok</span>
        <span class="badge bg-light text-dark">Total: {{ $stocks->total() }}</span>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('stocks.index') }}" class="row g-2 mb-3">
            <div class="col-md-8">
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    class="form-control"
                    placeholder="Cari nama bahan, ID, atau satuan..."
                >
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search"></i> Cari
                </button>
                @if($search !== '')
                    <a href="{{ route('stocks.index') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-x-circle"></i> Reset
                    </a>
                @endif
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Bahan</th>
                        <th>Satuan</th>
                        <th class="text-end">Stok Saat Ini</th>
                        <th class="text-end">Stok Minimum</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($stocks as $stock)
                        @php
                            $currentStock = (float) $stock->current_stock;
                            $minimumStock = (float) $stock->MinStock;
                            $isCritical = $currentStock <= $minimumStock;
                        @endphp
                        <tr>
                            <td><code>{{ $stock->StockID }}</code></td>
                            <td class="fw-semibold">{{ $stock->Name }}</td>
                            <td>{{ $stock->Unit }}</td>
                            <td class="text-end {{ $isCritical ? 'text-danger fw-semibold' : '' }}">
                                {{ number_format($currentStock, 2, ',', '.') }} {{ $stock->Unit }}
                            </td>
                            <td class="text-end">{{ number_format($minimumStock, 2, ',', '.') }} {{ $stock->Unit }}</td>
                            <td>
                                @if($isCritical)
                                    <span class="badge bg-danger">Kritis</span>
                                @else
                                    <span class="badge bg-success">Aman</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <a href="{{ route('stocks.edit', $stock->StockID) }}" class="btn btn-sm btn-outline-warning">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form action="{{ route('stocks.destroy', $stock->StockID) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus bahan stok ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                <i class="bi bi-inbox"></i> Belum ada data stok.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($stocks->hasPages())
            <div class="mt-3">{{ $stocks->links() }}</div>
        @endif
    </div>
</div>

<div class="card mb-3">
    <div class="card-header"><i class="bi bi-box-arrow-in-down"></i> Barang Masuk</div>
    <div class="card-body">
        <form action="{{ route('stocks.incoming') }}" method="POST">
            @csrf
            <div class="row g-3">
                <div class="col-md-3">
                    <label for="incoming_stock_id" class="form-label">Bahan Stok</label>
                    <select id="incoming_stock_id" name="stock_id" class="form-select @error('stock_id') is-invalid @enderror" required>
                        <option value="">Pilih bahan</option>
                        @foreach($stockOptions as $stock)
                            <option value="{{ $stock->StockID }}" {{ old('stock_id') === $stock->StockID ? 'selected' : '' }}>{{ $stock->Name }} ({{ $stock->Unit }})</option>
                        @endforeach
                    </select>
                    @error('stock_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-2">
                    <label for="incoming_quantity" class="form-label">Jumlah</label>
                    <input id="incoming_quantity" type="number" step="0.01" min="0.01" name="quantity" value="{{ old('quantity') }}" class="form-control @error('quantity') is-invalid @enderror" required>
                </div>
                <div class="col-md-2">
                    <label for="incoming_log_date" class="form-label">Tanggal Catat</label>
                    <input id="incoming_log_date" type="date" name="log_date" value="{{ old('log_date', now()->toDateString()) }}" class="form-control" required>
                </div>
                <div class="col-md-2">
                    <label for="incoming_in_date" class="form-label">Tanggal Datang</label>
                    <input id="incoming_in_date" type="date" name="in_date" value="{{ old('in_date', now()->toDateString()) }}" class="form-control" required>
                </div>
                <div class="col-md-2">
                    <label for="incoming_exp_date" class="form-label">Tanggal Kedaluwarsa</label>
                    <input id="incoming_exp_date" type="date" name="exp_date" value="{{ old('exp_date') }}" class="form-control">
                </div>
                <div class="col-md-1 d-flex align-items-end">
                    <button type="submit" class="btn btn-success w-100" title="Catat barang masuk"><i class="bi bi-plus-circle"></i></button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header"><i class="bi bi-clock-history"></i> Riwayat Barang Masuk Terakhir</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped mb-0">
                <thead><tr><th>Tanggal Catat</th><th>Bahan</th><th class="text-end">Jumlah Masuk</th><th>Tanggal Datang</th><th>Tanggal Kedaluwarsa</th></tr></thead>
                <tbody>
                    @forelse($recentIncomingLogs as $log)
                        <tr>
                            <td>{{ optional($log->LogDate)->format('d/m/Y') ?? '-' }}</td>
                            <td class="fw-semibold">{{ $log->stock->Name ?? '-' }}</td>
                            <td class="text-end text-success fw-semibold">+{{ number_format($log->Quantity, 2, ',', '.') }} {{ $log->stock->Unit ?? '' }}</td>
                            <td>{{ optional($log->InDate)->format('d/m/Y') ?? '-' }}</td>
                            <td>{{ optional($log->ExpDate)->format('d/m/Y') ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">Belum ada riwayat barang masuk.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
