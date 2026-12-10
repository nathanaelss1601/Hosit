<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Transaction;
use App\Models\Expense;
use App\Models\Product;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        // Cegah akses dashboard untuk stockist
        if ($user->isStockist()) {
            return redirect()->route('transactions.index');
        }

        // Data untuk hari ini
        $today = Carbon::today();
        $thisMonth = Carbon::now()->startOfMonth();

        // Pemasukan (Transaksi)
        $todayIncome = Transaction::whereDate('TransactionDate', $today)
            ->sum('TotalAmount');

        $monthlyIncome = Transaction::where('TransactionDate', '>=', $thisMonth->format('Y-m-d'))
            ->sum('TotalAmount');

        // Pengeluaran
        $todayExpenses = Expense::whereDate('ExpenseDate', $today)->sum('Amount');
        $monthlyExpenses = Expense::where('ExpenseDate', '>=', $thisMonth->format('Y-m-d'))->sum('Amount');

        // Laba bersih kasar (detail stok tidak memiliki harga pokok pada ERD)
        $todayProfit = 0;
        $monthlyProfit = 0;

        if ($user->isAdmin()) {
            $todayProfit = $todayIncome - $todayExpenses;
            $monthlyProfit = $monthlyIncome - $monthlyExpenses;
        }

        // Recent transactions
        $recentTransactions = Transaction::with(['user', 'details'])
            ->orderBy('TransactionDate', 'desc')
            ->limit(10)
            ->get();

        // Recent expenses (admin only)
        $recentExpenses = [];
        if ($user->isAdmin()) {
            $recentExpenses = Expense::with('user')
                ->orderBy('ExpenseDate', 'desc')
                ->limit(5)
                ->get();
        }

        return view('dashboard.index', compact(
            'todayIncome',
            'monthlyIncome',
            'todayExpenses',
            'monthlyExpenses',
            'todayProfit',
            'monthlyProfit',
            'recentTransactions',
            'recentExpenses'
        ));
    }
}
