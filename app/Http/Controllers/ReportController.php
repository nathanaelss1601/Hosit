<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Transaction;
use App\Models\Expense;
use App\Models\Stock;
use App\Models\TransactionItem;
use App\Models\TransactionDetail;
use App\Services\LinearRegressionStockPredictor;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        [$startDate, $endDate] = $this->getReportDateRange($request);
        
        // Pemasukan (Total Penjualan)
        $totalIncome = Transaction::whereBetween('TransactionDate', [$startDate, $endDate])
            ->sum('TotalAmount');
        
        // Pengeluaran
        $totalExpenses = Expense::whereBetween('ExpenseDate', [$startDate, $endDate])
            ->sum('Amount');
        
        // Laba bersih kasar: Pemasukan - Pengeluaran
        $netProfit = $totalIncome - $totalExpenses;
        
        // Grafik Pemasukan vs Pengeluaran per hari
        $dailyData = $this->getDailyFinancialData($startDate, $endDate);
        
        // Top selling products
        $topProducts = TransactionDetail::select('MenuID', DB::raw('SUM(Quantity) as total_qty'), DB::raw('SUM(SubtotalPrice) as total_sales'))
            ->with('menu')
            ->whereHas('transaction', function($q) use ($startDate, $endDate) {
                $q->whereBetween('TransactionDate', [$startDate, $endDate]);
            })
            ->groupBy('MenuID')
            ->orderBy('total_sales', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($row) {
                $row->product_name = $row->menu?->Name ?? $row->MenuID;
                return $row;
            });
        
        // Expense by category
        $expensesByCategory = Expense::select('Category', DB::raw('SUM(Amount) as total'))
            ->whereBetween('ExpenseDate', [$startDate, $endDate])
            ->groupBy('Category')
            ->orderBy('total', 'desc')
            ->get();
        
        return view('reports.index', compact(
            'startDate',
            'endDate',
            'totalIncome',
            'totalExpenses',
            'netProfit',
            'dailyData',
            'topProducts',
            'expensesByCategory'
        ));
    }
    
    public function sales(Request $request)
    {
        [$startDate, $endDate] = $this->getReportDateRange($request);
        
        $transactions = Transaction::with(['user', 'details'])
            ->whereBetween('TransactionDate', [$startDate, $endDate])
            ->orderBy('TransactionDate', 'desc')
            ->paginate(20);
        
        $totalSales = Transaction::whereBetween('TransactionDate', [$startDate, $endDate])
            ->sum('TotalAmount');
        
        return view('reports.sales', compact('transactions', 'startDate', 'endDate', 'totalSales'));
    }
    
    public function profit(Request $request)
    {
        [$startDate, $endDate] = $this->getReportDateRange($request);
        
        $totalIncome = Transaction::whereBetween('TransactionDate', [$startDate, $endDate])
            ->sum('TotalAmount');
        
        $totalExpenses = Expense::whereBetween('ExpenseDate', [$startDate, $endDate])
            ->sum('Amount');
        
        $netProfit = $totalIncome - $totalExpenses;
        $dailyData = $this->getDailyFinancialData($startDate, $endDate);
        
        return view('reports.profit', compact(
            'startDate',
            'endDate',
            'totalIncome',
            'totalExpenses',
            'netProfit',
            'dailyData'
        ));
    }
    
    public function expenses(Request $request)
    {
        [$startDate, $endDate] = $this->getReportDateRange($request);
        
        $expenses = Expense::with('user')
            ->whereBetween('ExpenseDate', [$startDate, $endDate])
            ->orderBy('ExpenseDate', 'desc')
            ->paginate(20);
        
        $totalExpenses = Expense::whereBetween('ExpenseDate', [$startDate, $endDate])
            ->sum('Amount');
        
        return view('reports.expenses', compact('expenses', 'startDate', 'endDate', 'totalExpenses'));
    }

    public function stockPrediction(Request $request)
    {
        $historyDays = (int) $request->input('history_days', 30);
        $forecastDays = (int) $request->input('forecast_days', 14);

        $historyDays = max(7, min(180, $historyDays));
        $forecastDays = max(7, min(90, $forecastDays));

        $today = Carbon::today();
        $historyStart = $today->copy()->subDays($historyDays - 1)->toDateString();
        $historyEnd = $today->toDateString();

        $batchTotals = DB::table('Stock_Batches')
            ->select('StockID', DB::raw('SUM(InitialQuantity) as total_batch_qty'))
            ->groupBy('StockID');

        $logTotals = DB::table('Stock_Logs')
            ->select(
                'StockID',
                DB::raw("SUM(CASE
                    WHEN LOWER(Type) IN ('in', 'masuk', 'restock', 'add', 'adjustment+') THEN Quantity
                    WHEN LOWER(Type) IN ('out', 'keluar', 'usage', 'waste', 'adjustment-') THEN -Quantity
                    ELSE 0
                END) as net_log_qty")
            )
            ->groupBy('StockID');

        $usageRows = DB::table('Recipes as r')
            ->join('Transaction_Details as td', 'td.MenuID', '=', 'r.MenuID')
            ->join('Transactions as t', 't.TransactionID', '=', 'td.TransactionID')
            ->whereBetween('t.TransactionDate', [$historyStart, $historyEnd])
            ->select(
                'r.StockID',
                't.TransactionDate',
                DB::raw('SUM(r.Quantity * td.Quantity) as used_qty')
            )
            ->groupBy('r.StockID', 't.TransactionDate')
            ->get();

        $usageByStockAndDate = [];
        foreach ($usageRows as $row) {
            $usageByStockAndDate[$row->StockID][$row->TransactionDate]
                = (float) ($usageByStockAndDate[$row->StockID][$row->TransactionDate] ?? 0)
                + (float) $row->used_qty;
        }

        $predictor = new LinearRegressionStockPredictor();

        $predictions = Stock::query()
            ->leftJoinSub($batchTotals, 'batch_totals', function ($join) {
                $join->on('Stocks.StockID', '=', 'batch_totals.StockID');
            })
            ->leftJoinSub($logTotals, 'log_totals', function ($join) {
                $join->on('Stocks.StockID', '=', 'log_totals.StockID');
            })
            ->select(
                'Stocks.StockID',
                'Stocks.Name',
                'Stocks.Unit',
                'Stocks.MinStock',
                DB::raw('COALESCE(batch_totals.total_batch_qty, 0) + COALESCE(log_totals.net_log_qty, 0) as current_stock')
            )
            ->orderBy('Stocks.Name')
            ->get()
            ->map(function ($stock) use ($historyDays, $forecastDays, $historyStart, $historyEnd, $usageByStockAndDate, $predictor) {
                $currentStock = (float) $stock->current_stock;
                $minStock = (float) $stock->MinStock;

                $dailyUsage = [];
                $usageByDate = $usageByStockAndDate[$stock->StockID] ?? [];
                $date = Carbon::parse($historyStart);
                $historyEndDate = Carbon::parse($historyEnd);

                while ($date->lte($historyEndDate)) {
                    $dateKey = $date->format('Y-m-d');
                    $dailyUsage[] = (float) ($usageByDate[$dateKey] ?? 0);
                    $date->addDay();
                }

                $prediction = $predictor->predict($dailyUsage, $forecastDays);
                $totalUsage = array_sum($dailyUsage);
                $avgDailyUsage = (float) $prediction['avg_daily_usage'];
                $forecastUsage = (float) $prediction['forecast_usage'];
                $projectedStock = $currentStock - $forecastUsage;
                $suggestedReorderQty = max(($minStock + $forecastUsage) - $currentStock, 0);

                $daysUntilMin = null;
                if ($avgDailyUsage > 0) {
                    $daysUntilMin = max(($currentStock - $minStock) / $avgDailyUsage, 0);
                }

                $status = 'aman';
                if ($currentStock <= $minStock) {
                    $status = 'kritis';
                } elseif ($daysUntilMin !== null && $daysUntilMin <= 7) {
                    $status = 'peringatan';
                }

                return [
                    'stock_id' => $stock->StockID,
                    'name' => $stock->Name,
                    'unit' => $stock->Unit,
                    'min_stock' => $minStock,
                    'current_stock' => $currentStock,
                    'total_usage' => $totalUsage,
                    'avg_daily_usage' => $avgDailyUsage,
                    'forecast_usage' => $forecastUsage,
                    'projected_stock' => $projectedStock,
                    'days_until_min' => $daysUntilMin,
                    'suggested_reorder_qty' => $suggestedReorderQty,
                    'status' => $status,
                    'linear_slope' => (float) $prediction['slope'],
                    'linear_intercept' => (float) $prediction['intercept'],
                    'r_squared' => (float) $prediction['r_squared'],
                ];
            })
            ->sortBy(fn ($row) => [
                $row['status'] === 'kritis' ? 0 : ($row['status'] === 'peringatan' ? 1 : 2),
                $row['days_until_min'] ?? PHP_INT_MAX,
            ])
            ->values();

        $summary = [
            'total_items' => $predictions->count(),
            'critical_items' => $predictions->where('status', 'kritis')->count(),
            'warning_items' => $predictions->where('status', 'peringatan')->count(),
            'safe_items' => $predictions->where('status', 'aman')->count(),
        ];

        return view('reports.stock-prediction', compact(
            'predictions',
            'summary',
            'historyDays',
            'forecastDays',
            'historyStart',
            'historyEnd'
        ));
    }
    
    private function getReportDateRange(Request $request): array
    {
        $defaultStart = Carbon::now()->startOfMonth()->format('Y-m-d');
        $defaultEnd = Carbon::now()->format('Y-m-d');

        if (!$request->hasAny(['start_date', 'end_date'])) {
            return [$defaultStart, $defaultEnd];
        }

        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ], [
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'end_date.required' => 'Tanggal selesai wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal mulai tidak boleh lebih dari tanggal selesai.',
        ]);

        return [$validated['start_date'], $validated['end_date']];
    }

    private function getDailyFinancialData($startDate, $endDate)
    {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);
        
        $dailyData = [];
        
        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            $dayStr = $date->format('Y-m-d');
            
            $income = Transaction::whereDate('TransactionDate', $date)
                ->sum('TotalAmount');
            
            $expense = Expense::whereDate('ExpenseDate', $date)
                ->sum('Amount');
            
            $dailyData[] = [
                'date' => $date->format('d M'),
                'income' => $income,
                'expense' => $expense,
                'profit' => $income - $expense,
            ];
        }
        
        return $dailyData;
    }
    
    public function export(Request $request)
    {
        [$startDate, $endDate] = $this->getReportDateRange($request);
        
        $transactions = Transaction::whereBetween('TransactionDate', [$startDate, $endDate])
            ->orderBy('TransactionDate', 'desc')
            ->get();

        $expenses = Expense::whereBetween('ExpenseDate', [$startDate, $endDate])->get();

        $totalIncome = $transactions->sum('TotalAmount');
        $totalExpenses = $expenses->sum('Amount');
        $netProfit = $totalIncome - $totalExpenses;
        
        $filename = "laporan_keuangan_{$startDate}_to_{$endDate}.csv";
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];
        
        $callback = function() use ($transactions, $expenses, $totalIncome, $totalExpenses, $netProfit) {
            $file = fopen('php://output', 'w');
            
            // Header
            fputcsv($file, ['LAPORAN KEUANGAN']);
            fputcsv($file, ['']);
            
            // Transactions
            fputcsv($file, ['PEMASUKAN (TRANSAKSI)']);
            fputcsv($file, ['Invoice', 'Tanggal', 'Total']);
            foreach ($transactions as $t) {
                fputcsv($file, [
                    $t->TransactionID,
                    $t->TransactionDate->format('Y-m-d'),
                    $t->TotalAmount,
                ]);
            }
            
            fputcsv($file, ['']);
            
            // Expenses
            fputcsv($file, ['PENGELUARAN']);
            fputcsv($file, ['Tanggal', 'Kategori', 'Deskripsi', 'Jumlah']);
            foreach ($expenses as $e) {
                fputcsv($file, [
                    $e->ExpenseDate->format('Y-m-d'),
                    $e->Category,
                    $e->Description,
                    $e->Amount
                ]);
            }
            
            fputcsv($file, ['']);
            fputcsv($file, ['RINGKASAN']);
            fputcsv($file, ['Total Pemasukan', $totalIncome]);
            fputcsv($file, ['Total Pengeluaran', $totalExpenses]);
            fputcsv($file, ['Laba Bersih', $netProfit]);
            
            fclose($file);
        };
        
        return response()->stream($callback, 200, $headers);
    }
}
