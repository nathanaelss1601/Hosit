@extends('layouts.app')

@section('title', 'Prediksi Stok')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="bi bi-graph-up"></i> Prediksi Stok</h2>
        <p class="text-muted mb-0">Estimasi kebutuhan stok menggunakan model Regresi Linear dari pemakaian bahan harian.</p>
    </div>
    @if(auth()->user()->isStockist())
        <a href="{{ route('stocks.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Kembali ke Stok
        </a>
    @else
        <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Kembali ke Laporan
        </a>
    @endif
</div>

<div class="card">
    <div class="card-body">
        <form method="GET" action="{{ route('reports.stock-prediction') }}" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label for="history_days" class="form-label">Periode Histori (hari)</label>
                <input
                    type="number"
                    min="7"
                    max="180"
                    name="history_days"
                    id="history_days"
                    class="form-control"
                    value="{{ $historyDays }}"
                >
                <small class="text-muted">Semakin panjang periode, prediksi cenderung lebih stabil.</small>
            </div>
            <div class="col-md-4">
                <label for="forecast_days" class="form-label">Horizon Prediksi (hari)</label>
                <input
                    type="number"
                    min="7"
                    max="90"
                    name="forecast_days"
                    id="forecast_days"
                    class="form-control"
                    value="{{ $forecastDays }}"
                >
                <small class="text-muted">Jumlah hari ke depan untuk estimasi kebutuhan.</small>
            </div>
            <div class="col-md-4 d-grid">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-funnel"></i> Terapkan Prediksi
                </button>
            </div>
        </form>

        <hr>

        <div class="row g-3">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="label">Total Bahan</div>
                    <div class="value" style="font-size: 1.7rem;">{{ $summary['total_items'] }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card border border-danger-subtle">
                    <div class="label">Kritis</div>
                    <div class="value text-danger" style="font-size: 1.7rem;">{{ $summary['critical_items'] }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card border border-warning-subtle">
                    <div class="label">Peringatan</div>
                    <div class="value text-warning" style="font-size: 1.7rem;">{{ $summary['warning_items'] }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card border border-success-subtle">
                    <div class="label">Aman</div>
                    <div class="value text-success" style="font-size: 1.7rem;">{{ $summary['safe_items'] }}</div>
                </div>
            </div>
        </div>

        <p class="text-muted mt-3 mb-0">
            Data historis dipakai dari {{ \Carbon\Carbon::parse($historyStart)->format('d M Y') }} hingga {{ \Carbon\Carbon::parse($historyEnd)->format('d M Y') }}.
        </p>
    </div>
</div>

<div class="card mt-3">
    <div class="card-header">
        <i class="bi bi-table"></i> Detail Prediksi Per Bahan
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>Bahan</th>
                        <th class="text-end">Stok Saat Ini</th>
                        <th class="text-end">Min Stok</th>
                        <th class="text-end">Pakai / Hari</th>
                        <th class="text-end">Prediksi Pemakaian</th>
                        <th class="text-end">Stok Proyeksi</th>
                        <th class="text-end">Hari Menuju Min</th>
                        <th class="text-end">Saran Restok</th>
                        <th class="text-end">Slope (a)</th>
                        <th class="text-end">R²</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($predictions as $row)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $row['name'] }}</div>
                                <small class="text-muted">{{ $row['stock_id'] }}</small>
                            </td>
                            <td class="text-end">{{ number_format($row['current_stock'], 2, ',', '.') }} {{ $row['unit'] }}</td>
                            <td class="text-end">{{ number_format($row['min_stock'], 2, ',', '.') }} {{ $row['unit'] }}</td>
                            <td class="text-end">{{ number_format($row['avg_daily_usage'], 2, ',', '.') }} {{ $row['unit'] }}</td>
                            <td class="text-end">{{ number_format($row['forecast_usage'], 2, ',', '.') }} {{ $row['unit'] }}</td>
                            <td class="text-end {{ $row['projected_stock'] < $row['min_stock'] ? 'text-danger fw-semibold' : '' }}">
                                {{ number_format($row['projected_stock'], 2, ',', '.') }} {{ $row['unit'] }}
                            </td>
                            <td class="text-end">
                                @if($row['days_until_min'] === null)
                                    <span class="text-muted">-</span>
                                @else
                                    {{ number_format($row['days_until_min'], 1, ',', '.') }} hari
                                @endif
                            </td>
                            <td class="text-end {{ $row['suggested_reorder_qty'] > 0 ? 'text-danger fw-semibold' : 'text-success' }}">
                                {{ number_format($row['suggested_reorder_qty'], 2, ',', '.') }} {{ $row['unit'] }}
                            </td>
                            <td class="text-end">
                                {{ number_format($row['linear_slope'], 4, ',', '.') }}
                            </td>
                            <td class="text-end">
                                {{ number_format($row['r_squared'], 4, ',', '.') }}
                            </td>
                            <td>
                                @if($row['status'] === 'kritis')
                                    <span class="badge bg-danger">Kritis</span>
                                @elseif($row['status'] === 'peringatan')
                                    <span class="badge bg-warning text-dark">Peringatan</span>
                                @else
                                    <span class="badge bg-success">Aman</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center text-muted py-4">Belum ada data stok untuk diprediksi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="alert alert-light border mt-3 mb-0">
    <strong><i class="bi bi-calculator"></i> Metode:</strong>
    Regresi Linear <code>y = ax + b</code>. Nilai <code>R²</code> menunjukkan seberapa baik tren pemakaian dijelaskan oleh model.
</div>
@endsection
