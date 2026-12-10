<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\StockLog;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller
{
    public function index()
    {
        $transactions = Transaction::with(['user', 'details'])
            ->orderBy('TransactionDate', 'desc')
            ->paginate(20);
        
        return view('transactions.index', compact('transactions'));
    }

    public function pos()
    {
        $products = Product::with('category')->get();
        
        return view('transactions.pos', compact('products'));
    }

    public function createFromPos(Request $request)
    {
        $validated = $request->validate([
            'items' => 'nullable|array',
            'items.*.product_id' => 'nullable|exists:Menus,MenuID',
            'items.*.quantity' => 'nullable|integer|min:1',
            'customer_name' => 'nullable|string',
            'payment_method' => 'required|in:cash,card,qris,transfer',
            'payment_amount' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'custom_description' => 'nullable|string',
            'custom_amount' => 'nullable|numeric|min:0',
        ]);

        DB::beginTransaction();
        try {
            $subtotal = 0;
            $itemsData = [];

            // Calculate subtotal and prepare items data from products
            if (!empty($validated['items'])) {
                foreach ($validated['items'] as $item) {
                    if (empty($item['product_id'])) {
                        continue;
                    }
                    
                    $product = Product::findOrFail($item['product_id']);

                    $itemSubtotal = $product->price * $item['quantity'];
                    $subtotal += $itemSubtotal;

                    $itemsData[] = [
                        'MenuID' => $product->MenuID,
                        'Quantity' => $item['quantity'],
                        'Price' => $product->Price,
                        'SubtotalPrice' => $itemSubtotal,
                    ];
                }
            }

            // Add custom income if provided
            $customAmount = (float) ($validated['custom_amount'] ?? 0);
            if ($customAmount > 0) {
                $subtotal += $customAmount;
                $itemsData[] = [
                    'product_id' => null,
                    'product_name' => $validated['custom_description'] ?? 'Pendapatan Custom',
                    'quantity' => 1,
                    'price' => $customAmount,
                    'cost' => 0,
                    'subtotal' => $customAmount,
                    'notes' => null,
                ];
            }

            // Validate that at least one item exists
            if (empty($itemsData)) {
                return back()->with('error', 'Pilih setidaknya satu produk atau masukkan pendapatan custom!')->withInput();
            }

            // Apply discount
            $discount = (float) ($validated['discount'] ?? 0);
            $total = $subtotal - $discount;

            if ($validated['payment_amount'] < $total) {
                return back()
                    ->with('error', 'Jumlah bayar lebih rendah dari total transaksi!')
                    ->withInput();
            }

            $changeAmount = $validated['payment_amount'] - $total;

            // Create transaction
            $transaction = Transaction::create([
                'TransactionID' => 'TRX' . strtoupper(substr(bin2hex(random_bytes(5)), 0, 7)),
                'UserID' => auth()->id(),
                'TransactionDate' => now()->toDateString(),
                'DiscountID' => null,
                'DiscountType' => $discount > 0 ? 'manual' : '',
                'DiscountAmount' => $discount,
                'DiscountReason' => $validated['notes'] ?? '',
                'SubTotal' => $subtotal,
                'TotalAmount' => $total,
                'PaymentMethod' => $validated['payment_method'],
            ]);

            foreach ($itemsData as $itemData) {
                if (empty($itemData['MenuID'])) {
                    continue;
                }
                $transaction->details()->create([
                    'DetailID' => 'DTL' . strtoupper(substr(bin2hex(random_bytes(5)), 0, 7)),
                    'MenuID' => $itemData['MenuID'],
                    'DiscountID' => null,
                    'Quantity' => $itemData['Quantity'],
                    'Price' => $itemData['Price'],
                    'DiscountAmount' => 0,
                    'SubtotalPrice' => $itemData['SubtotalPrice'],
                ]);
            }
            

            // Calculate ingredient usage and validate availability before saving.
            $neededByStock = [];
            foreach ($itemsData as $itemData) {
                if (empty($itemData['MenuID'])) {
                    continue;
                }

                $menuQuantity = (float) $itemData['Quantity'];
                foreach (Recipe::with('stock')->where('MenuID', $itemData['MenuID'])->get() as $recipe) {
                    $stockId = $recipe->StockID;
                    $neededByStock[$stockId] = ($neededByStock[$stockId] ?? 0)
                        + ((float) $recipe->Quantity * $menuQuantity);
                }
            }

            foreach ($neededByStock as $stockId => $neededQuantity) {
                $stock = \App\Models\Stock::findOrFail($stockId);
                $currentStock = $this->getAvailableStock($stockId);

                if ($neededQuantity > $currentStock) {
                    throw new \RuntimeException(
                        'Stok ' . $stock->Name . ' tidak mencukupi. Dibutuhkan ' .
                        number_format($neededQuantity, 2, ',', '.') . ' ' . $stock->Unit .
                        ', tersedia ' . number_format($currentStock, 2, ',', '.') . ' ' . $stock->Unit . '.'
                    );
                }
            }

            foreach ($neededByStock as $stockId => $neededQuantity) {
                StockLog::create([
                    'LogID' => 'LOG' . strtoupper(substr(bin2hex(random_bytes(5)), 0, 7)),
                    'StockID' => $stockId,
                    'Type' => 'usage',
                    'Quantity' => $neededQuantity,
                    'LogDate' => now()->toDateString(),
                    'InDate' => now()->toDateString(),
                    'ExpDate' => now()->addYear()->toDateString(),
                ]);
            }

            DB::commit();

            return redirect()->route('transactions.show', $transaction->id)
                ->with('success', 'Transaksi berhasil dibuat!');

        } catch (\Exception $e) {
            DB::rollback();
            return back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $transaction = Transaction::with(['user', 'details.menu'])
            ->findOrFail($id);
        
        return view('transactions.show', compact('transaction'));
    }

    public function destroy($id)
    {
        $transaction = Transaction::findOrFail($id);
        
        // Only allow deletion if admin
        if (!auth()->user()->isAdmin()) {
            abort(403);
        }

        DB::beginTransaction();
        try {
            $returnedByStock = [];

            foreach ($transaction->details()->with('menu')->get() as $detail) {
                foreach (Recipe::where('MenuID', $detail->MenuID)->get() as $recipe) {
                    $returnedByStock[$recipe->StockID] = ($returnedByStock[$recipe->StockID] ?? 0)
                        + ((float) $recipe->Quantity * (float) $detail->Quantity);
                }
            }

            foreach ($returnedByStock as $stockId => $returnedQuantity) {
                StockLog::create([
                    'LogID' => 'LOG' . strtoupper(substr(bin2hex(random_bytes(5)), 0, 7)),
                    'StockID' => $stockId,
                    'Type' => 'in',
                    'Quantity' => $returnedQuantity,
                    'LogDate' => now()->toDateString(),
                    'InDate' => now()->toDateString(),
                    'ExpDate' => now()->addYear()->toDateString(),
                ]);
            }

            // (Stock usage is reversed above because stock logs track every transaction.)

            $transaction->delete();

            DB::commit();

            return redirect()->route('transactions.index')
                ->with('success', 'Transaksi berhasil dihapus!');

        } catch (\Exception $e) {
            DB::rollback();
            return back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    private function getAvailableStock(string $stockId): float
    {
        $batchQuantity = (float) DB::table('Stock_Batches')
            ->where('StockID', $stockId)
            ->sum('InitialQuantity');

        $logQuantity = (float) DB::table('Stock_Logs')
            ->where('StockID', $stockId)
            ->selectRaw("COALESCE(SUM(CASE
                WHEN LOWER(Type) IN ('in', 'masuk', 'restock', 'add', 'adjustment+') THEN Quantity
                WHEN LOWER(Type) IN ('out', 'keluar', 'usage', 'waste', 'adjustment-') THEN -Quantity
                ELSE 0
            END), 0) as net_quantity")
            ->value('net_quantity');

        return max($batchQuantity + $logQuantity, 0);
    }
}
