<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\CategoryController;

// Authentication Routes
Route::redirect('/', '/login');
Route::post('/', function () {
    return redirect()->route('login');
})->withoutMiddleware([VerifyCsrfToken::class]);
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Protected Routes
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Transaction Routes (Kasir & Admin)
    Route::middleware(['kasir-access'])->group(function () {
        Route::resource('transactions', TransactionController::class)->only(['index', 'show', 'destroy']);
        Route::get('/pos', [TransactionController::class, 'pos'])->name('pos');
        Route::post('/transactions/create-from-pos', [TransactionController::class, 'createFromPos'])->name('transactions.create-from-pos');
    });

    // Admin Only Routes
    Route::middleware(['admin'])->group(function () {
        // Route::resource('products', ProductController::class); removed: inventory access is granted separately
        Route::get('expenses/{expense}/receipt', [ExpenseController::class, 'receipt'])->name('expenses.receipt');
        Route::resource('expenses', ExpenseController::class);

        // Reports
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/sales', [ReportController::class, 'sales'])->name('reports.sales');
        Route::get('/reports/profit', [ReportController::class, 'profit'])->name('reports.profit');
        Route::get('/reports/expenses', [ReportController::class, 'expenses'])->name('reports.expenses');
        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');

        // User Management
        Route::resource('users', UserController::class)->except(['show']);

        // Category Management
        Route::resource('categories', CategoryController::class);
    });

    // Stock Access Routes
    Route::middleware(['stock-access'])->group(function () {
        Route::resource('stocks', StockController::class)->except(['show']);
        Route::post('/stocks/incoming', [StockController::class, 'incoming'])->name('stocks.incoming');

        // Recipe management
        Route::get('/recipes', [RecipeController::class, 'index'])->name('recipes.index');
        Route::get('/recipes/{menu}/edit', [RecipeController::class, 'edit'])->name('recipes.edit');
        Route::put('/recipes/{menu}', [RecipeController::class, 'update'])->name('recipes.update');
        Route::delete('/recipes/{recipe}', [RecipeController::class, 'destroy'])->name('recipes.destroy');
  
        // Product routes
        Route::resource('products', ProductController::class);

        // Reports
        Route::get('/reports/stock-prediction', [ReportController::class, 'stockPrediction'])->name('reports.stock-prediction');
    });
});

