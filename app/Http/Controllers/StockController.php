<?php

namespace App\Http\Controllers;

use App\Models\Stock;
use App\Models\StockLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));

        $batchTotals = DB::table('Stock_Batches')
            ->select('StockID', DB::raw('SUM(InitialQuantity) as batch_qty'))
            ->groupBy('StockID');

        $logTotals = DB::table('Stock_Logs')
            ->select(
                'StockID',
                DB::raw("SUM(CASE
                    WHEN LOWER(Type) IN ('in', 'masuk', 'restock', 'add', 'adjustment+') THEN Quantity
                    WHEN LOWER(Type) IN ('out', 'keluar', 'usage', 'waste', 'adjustment-') THEN -Quantity
                    ELSE 0
                END) as log_qty")
            )
            ->groupBy('StockID');

        $stocks = Stock::query()
            ->leftJoinSub($batchTotals, 'batch_totals', function ($join) {
                $join->on('Stocks.StockID', '=', 'batch_totals.StockID');
            })
            ->leftJoinSub($logTotals, 'log_totals', function ($join) {
                $join->on('Stocks.StockID', '=', 'log_totals.StockID');
            })
            ->select(
                'Stocks.*',
                DB::raw('COALESCE(batch_totals.batch_qty, 0) + COALESCE(log_totals.log_qty, 0) as current_stock')
            )
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($where) use ($search) {
                    $where->where('Stocks.Name', 'like', '%' . $search . '%')
                        ->orWhere('Stocks.StockID', 'like', '%' . $search . '%')
                        ->orWhere('Stocks.Unit', 'like', '%' . $search . '%');
                });
            })
            ->orderBy('Stocks.Name')
            ->paginate(20)
            ->appends(['search' => $search]);

        $summary = [
            'total' => Stock::count(),
            'critical' => $stocks->getCollection()->filter(fn ($stock) => (float) $stock->current_stock <= (float) $stock->MinStock)->count(),
        ];

        $stockOptions = Stock::orderBy('Name')->get();
        $recentIncomingLogs = StockLog::with('stock')
            ->whereRaw("LOWER(Type) IN ('in', 'masuk', 'restock', 'add', 'adjustment+')") // Fixed log filtering
            ->orderByDesc('LogDate')
            ->limit(10)
            ->get();

        return view('stocks.index', compact('stocks', 'search', 'summary', 'stockOptions', 'recentIncomingLogs'));
    }

    public function create()
    {
        return view('stocks.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:255'],
            'min_stock' => ['required', 'numeric', 'min:0'],
        ], [
            'name.required' => 'Nama bahan wajib diisi.',
            'unit.required' => 'Satuan wajib diisi.',
            'min_stock.required' => 'Stok minimum wajib diisi.',
        ]);

        Stock::create([
            'StockID' => $this->generateStockId(),
            'Name' => $validated['name'],
            'Unit' => $validated['unit'],
            'MinStock' => $validated['min_stock'],
        ]);

        return redirect()->route('stocks.index')
            ->with('success', 'Data stok berhasil ditambahkan.');
    }

    public function edit(string $id)
    {
        $stock = Stock::findOrFail($id);
        return view('stocks.edit', compact('stock'));
    }

    public function update(Request $request, string $id)
    {
        $stock = Stock::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:255'],
            'min_stock' => ['required', 'numeric', 'min:0'],
        ], [
            'name.required' => 'Nama bahan wajib diisi.',
            'unit.required' => 'Satuan wajib diisi.',
            'min_stock.required' => 'Stok minimum wajib diisi.',
        ]);

        $stock->update([
            'Name' => $validated['name'],
            'Unit' => $validated['unit'],
            'MinStock' => $validated['min_stock'],
        ]);

        return redirect()->route('stocks.index')
            ->with('success', 'Data stok berhasil diperbarui.');
    }

    public function destroy(string $id)
    {
        $stock = Stock::findOrFail($id);

        if ($stock->batches()->exists() || $stock->logs()->exists() || $stock->recipes()->exists()) {
            return back()->with('error', 'Stok tidak dapat dihapus karena masih digunakan oleh batch, log, atau resep.');
        }

        $stock->delete();

        return redirect()->route('stocks.index')
            ->with('success', 'Data stok berhasil dihapus.');
    }

    public function incoming(Request $request)
    {
        $validated = $request->validate([
            'stock_id' => ['required', 'exists:Stocks,StockID'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'log_date' => ['required', 'date'],
            'in_date' => ['required', 'date'],
            'exp_date' => ['nullable', 'date', 'after_or_equal:in_date'],
        ], [
            'stock_id.required' => 'Pilih bahan stok.',
            'stock_id.exists' => 'Bahan stok tidak valid.',
            'quantity.required' => 'Jumlah barang masuk wajib diisi.',
            'quantity.gt' => 'Jumlah barang masuk harus lebih dari 0.',
            'log_date.required' => 'Tanggal pencatatan wajib diisi.',
            'in_date.required' => 'Tanggal kedatangan wajib diisi.',
            'exp_date.after_or_equal' => 'Tanggal kedaluwarsa tidak boleh sebelum tanggal kedatangan.',
        ]);

        StockLog::create([
            'LogID' => 'LOG' . strtoupper(substr(bin2hex(random_bytes(5)), 0, 7)),
            'StockID' => $validated['stock_id'],
            'Type' => 'in',
            'Quantity' => $validated['quantity'],
            'LogDate' => $validated['log_date'],
            'InDate' => $validated['in_date'],
            'ExpDate' => $validated['exp_date'] ?? $validated['in_date'],
        ]);

        return redirect()->route('stocks.index')
            ->with('success', 'Barang masuk berhasil dicatat dan stok diperbarui.');
    }

    private function generateStockId(): string
    {
        do {
            $id = 'STK' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 7));
        } while (Stock::whereKey($id)->exists());

        return $id;
    }
}
