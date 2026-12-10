<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Remove legacy tables and all foreign-key dependants before rebuilding the ERD.
        Schema::disableForeignKeyConstraints();
        foreach ([
            'attendance_logs', 'sessions', 'password_reset_tokens',
            'Transaction_Details', 'transaction_details', 'transaction_items',
            'Transactions', 'transactions', 'Stock_Batches', 'stock_batches',
            'Stock_Logs', 'stock_logs', 'Recipes', 'recipes',
            'Expenses', 'expenses', 'Discounts', 'discounts',
            'Menus', 'menus', 'Products', 'products',
            'Suppliers', 'suppliers', 'Stocks', 'stocks',
            'Categories', 'categories', 'Users', 'users',
            'tables',
        ] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();

        Schema::create('Categories', function (Blueprint $table) {
            $table->char('CategoryId', 10)->primary();
            $table->string('CategoryName', 255);
        });

        Schema::create('Menus', function (Blueprint $table) {
            $table->char('MenuID', 10)->primary();
            $table->string('Name', 255);
            $table->float('Price');
            $table->char('CategoryID', 10);
            $table->foreign('CategoryID')->references('CategoryId')->on('Categories')->cascadeOnUpdate()->restrictOnDelete();
        });

        Schema::create('Stocks', function (Blueprint $table) {
            $table->char('StockID', 10)->primary();
            $table->string('Name', 255);
            $table->string('Unit', 255);
            $table->float('MinStock');
        });

        Schema::create('Recipes', function (Blueprint $table) {
            $table->char('RecipeID', 10)->primary();
            $table->char('MenuID', 10);
            $table->char('StockID', 10);
            $table->float('Quantity');
            $table->foreign('MenuID')->references('MenuID')->on('Menus')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('StockID')->references('StockID')->on('Stocks')->cascadeOnUpdate()->cascadeOnDelete();
        });

        Schema::create('Suppliers', function (Blueprint $table) {
            $table->char('SupplierID', 10)->primary();
            $table->string('CompanyName', 255);
            $table->string('CPName', 255);
            $table->string('PhoneNumber', 20);
            $table->string('Description', 255);
        });

        Schema::create('Stock_Batches', function (Blueprint $table) {
            $table->char('BatchID', 10)->primary();
            $table->char('StockID', 10);
            $table->float('InitialQuantity');
            $table->char('SupplierID', 10);
            $table->float('PurchasePrice');
            $table->date('InDate');
            $table->date('ExpDate');
            $table->foreign('StockID')->references('StockID')->on('Stocks')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('SupplierID')->references('SupplierID')->on('Suppliers')->cascadeOnUpdate()->cascadeOnDelete();
        });

        Schema::create('Stock_Logs', function (Blueprint $table) {
            $table->char('LogID', 10)->primary();
            $table->char('StockID', 10);
            $table->string('Type', 20);
            $table->float('Quantity');
            $table->date('LogDate');
            $table->date('InDate');
            $table->date('ExpDate');
            $table->foreign('StockID')->references('StockID')->on('Stocks')->cascadeOnUpdate()->cascadeOnDelete();
        });

        Schema::create('Users', function (Blueprint $table) {
            $table->char('UserID', 10)->primary();
            $table->string('Name', 255);
            $table->integer('PhoneNumber');
            $table->string('Role', 10);
        });

        Schema::create('Expenses', function (Blueprint $table) {
            $table->char('ExpenseID', 10)->primary();
            $table->char('UserID', 10);
            $table->string('Category', 50);
            $table->date('ExpenseDate');
            $table->float('Amount');
            $table->string('Description', 255);
            $table->foreign('UserID')->references('UserID')->on('Users')->cascadeOnUpdate()->cascadeOnDelete();
        });

        Schema::create('Discounts', function (Blueprint $table) {
            $table->char('DiscountID', 10)->primary();
            $table->string('Name', 255);
            $table->string('Type', 50);
            $table->float('Value');
            $table->float('MinPurchase');
            $table->float('MaxDiscount');
            $table->date('StartDate');
            $table->date('EndDate');
            $table->boolean('Is_Active');
        });

        Schema::create('Transactions', function (Blueprint $table) {
            $table->char('TransactionID', 10)->primary();
            $table->char('UserID', 10);
            $table->date('TransactionDate');
            $table->char('DiscountID', 10)->nullable();
            $table->string('DiscountType', 50);
            $table->float('DiscountAmount');
            $table->string('DiscountReason', 255);
            $table->float('SubTotal');
            $table->float('TotalAmount');
            $table->string('PaymentMethod', 50);
            $table->foreign('UserID')->references('UserID')->on('Users')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('DiscountID')->references('DiscountID')->on('Discounts')->cascadeOnUpdate()->nullOnDelete();
        });

        Schema::create('Transaction_Details', function (Blueprint $table) {
            $table->char('DetailID', 10)->primary();
            $table->char('TransactionID', 10);
            $table->char('MenuID', 10);
            $table->char('DiscountID', 10)->nullable();
            $table->float('Quantity');
            $table->float('Price');
            $table->float('DiscountAmount');
            $table->float('SubtotalPrice');
            $table->foreign('TransactionID')->references('TransactionID')->on('Transactions')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('MenuID')->references('MenuID')->on('Menus')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('DiscountID')->references('DiscountID')->on('Discounts')->cascadeOnUpdate()->nullOnDelete();
        });

        // Laravel authentication infrastructure uses the ERD User primary key.
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->char('user_id', 10)->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach ([
            'attendance_logs', 'sessions', 'password_reset_tokens',
            'Transaction_Details', 'Transactions', 'Discounts', 'Expenses',
            'Stock_Logs', 'Stock_Batches', 'Recipes', 'Suppliers',
            'Menus', 'Stocks', 'Users', 'Categories',
        ] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();
    }
};
