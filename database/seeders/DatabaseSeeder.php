<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Menu;
use App\Models\User;
use App\Models\Recipe;
use App\Models\Stock;
use App\Models\StockBatch;
use App\Models\StockLog;
use App\Models\Supplier;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create Admin User
        User::updateOrCreate(
            ['UserID' => 'USR0000001'],
            [
                'Name' => 'Administrator',
                'Email' => 'admin@restaurant.com',
                'Password' => Hash::make('admin123'),
                'PhoneNumber' => 8123456789,
                'Role' => 'admin',
            ]
        );

        // Create Kasir User
        User::updateOrCreate(
            ['UserID' => 'USR0000002'],
            [
                'Name' => 'Kasir 1',
                'Email' => 'kasir@restaurant.com',
                'Password' => Hash::make('kasir123'),
                'PhoneNumber' => 8123456790,
                'Role' => 'kasir',
            ]
        );

        // Create Categories
        $categories = [
            'CAT0000001' => 'Makanan',
            'CAT0000002' => 'Minuman',
            'CAT0000003' => 'Snack',
            'CAT0000004' => 'Dessert',
        ];

        foreach ($categories as $id => $name) {
            Category::updateOrCreate(
                ['CategoryId' => $id],
                ['CategoryName' => $name]
            );
        }

        // Create Menus
        $menus = [
            ['MNU0000001', 'Nasi Goreng', 25000.0, 'CAT0000001'],
            ['MNU0000002', 'Mie Goreng', 20000.0, 'CAT0000001'],
            ['MNU0000003', 'Ayam Bakar', 30000.0, 'CAT0000001'],
            ['MNU0000004', 'Es Teh Manis', 5000.0, 'CAT0000002'],
            ['MNU0000005', 'Es Jeruk', 8000.0, 'CAT0000002'],
            ['MNU0000006', 'Kopi Hitam', 10000.0, 'CAT0000002'],
            ['MNU0000007', 'Kentang Goreng', 15000.0, 'CAT0000003'],
            ['MNU0000008', 'Es Krim', 12000.0, 'CAT0000004'],
        ];

        foreach ($menus as [$id, $name, $price, $categoryId]) {
            Menu::updateOrCreate(
                ['MenuID' => $id],
                ['Name' => $name, 'Price' => $price, 'CategoryID' => $categoryId]
            );
        }

        // Create supplier
        Supplier::updateOrCreate(
            ['SupplierID' => 'SUP0000001'],
            [
                'CompanyName' => 'Toko Bahan Hosit',
                'CPName' => 'Petugas Pembelian',
                'PhoneNumber' => '081234567890',
                'Description' => 'Supplier bahan pokok dan bahan pelengkap restoran.',
            ]
        );

        // Create stock items
        $stocks = [
            ['STK0000001', 'Beras', 'gram', 5000.0, 50000.0],
            ['STK0000002', 'Mie', 'gram', 3000.0, 30000.0],
            ['STK0000003', 'Daging Ayam', 'gram', 3000.0, 30000.0],
            ['STK0000004', 'Telur', 'butir', 50.0, 500.0],
            ['STK0000005', 'Kentang', 'gram', 3000.0, 20000.0],
            ['STK0000006', 'Minyak Goreng', 'ml', 3000.0, 30000.0],
            ['STK0000007', 'Teh', 'pcs', 50.0, 500.0],
            ['STK0000008', 'Gula Pasir', 'gram', 2000.0, 20000.0],
            ['STK0000009', 'Jeruk', 'butir', 20.0, 200.0],
            ['STK0000010', 'Kopi Bubuk', 'gram', 500.0, 5000.0],
            ['STK0000011', 'Es Batu', 'pcs', 200.0, 5000.0],
            ['STK0000012', 'Es Krim', 'pcs', 20.0, 300.0],
        ];

        foreach ($stocks as $index => [$id, $name, $unit, $minimum, $initialQuantity]) {
            Stock::updateOrCreate(
                ['StockID' => $id],
                ['Name' => $name, 'Unit' => $unit, 'MinStock' => $minimum]
            );

            StockBatch::updateOrCreate(
                ['BatchID' => 'BAT' . str_pad((string) ($index + 1), 7, '0', STR_PAD_LEFT)],
                [
                    'StockID' => $id,
                    'InitialQuantity' => $initialQuantity,
                    'SupplierID' => 'SUP0000001',
                    'PurchasePrice' => 0.0,
                    'InDate' => now()->toDateString(),
                    'ExpDate' => now()->addMonths(6)->toDateString(),
                ]
            );
        }

        // Recipe: [menu ID, stock ID, quantity per 1 menu]
        $recipes = [
            ['MNU0000001', 'STK0000001', 200.0], // Nasi Goreng - beras
            ['MNU0000001', 'STK0000003', 100.0], // Daging ayam
            ['MNU0000001', 'STK0000004', 1.0],   // Telur
            ['MNU0000001', 'STK0000006', 30.0],  // Minyak
            ['MNU0000002', 'STK0000002', 150.0], // Mie Goreng - mie
            ['MNU0000002', 'STK0000003', 80.0],
            ['MNU0000002', 'STK0000004', 1.0],
            ['MNU0000002', 'STK0000006', 30.0],
            ['MNU0000003', 'STK0000003', 200.0], // Ayam Bakar
            ['MNU0000003', 'STK0000006', 20.0],
            ['MNU0000004', 'STK0000007', 1.0],   // Es Teh
            ['MNU0000004', 'STK0000008', 30.0],
            ['MNU0000004', 'STK0000011', 1.0],
            ['MNU0000005', 'STK0000009', 2.0],   // Es Jeruk
            ['MNU0000005', 'STK0000008', 30.0],
            ['MNU0000005', 'STK0000011', 1.0],
            ['MNU0000006', 'STK0000010', 15.0],  // Kopi Hitam
            ['MNU0000006', 'STK0000011', 1.0],
            ['MNU0000006', 'STK0000008', 20.0],
            ['MNU0000007', 'STK0000005', 150.0], // Kentang Goreng
            ['MNU0000007', 'STK0000006', 30.0],
            ['MNU0000008', 'STK0000012', 1.0],   // Es Krim
        ];

        foreach ($recipes as $index => [$menuId, $stockId, $quantity]) {
            Recipe::updateOrCreate(
                ['RecipeID' => 'REC' . str_pad((string) ($index + 1), 7, '0', STR_PAD_LEFT)],
                [
                    'MenuID' => $menuId,
                    'StockID' => $stockId,
                    'Quantity' => $quantity,
                ]
            );
        }

        $this->call(DummyTransactionSeeder::class);
    }
}
