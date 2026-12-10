    <?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Recipe;
use App\Models\StockLog;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DummyTransactionSeeder extends Seeder
{
    public function run(): void
    {
        StockLog::where('LogID', 'like', 'DUM%')->delete();
        TransactionDetail::where('TransactionID', 'like', 'TRXDUM%')->delete();
        Transaction::where('TransactionID', 'like', 'TRXDUM%')->delete();

        $kasir = User::where('Role', 'kasir')->first()
            ?? User::where('Role', 'admin')->first()
            ?? User::first();

        if (!$kasir) {
            $this->command->warn('Tidak ada user. Jalankan DatabaseSeeder terlebih dahulu.');
            return;
        }

        $menus = Menu::whereIn('MenuID', [
            'MNU0000001',
            'MNU0000002',
            'MNU0000003',
            'MNU0000004',
            'MNU0000005',
        ])->get()->keyBy('MenuID');

        $sales = [
            [
                'id' => 'TRXDUM0001',
                'date' => now()->subDays(2)->toDateString(),
                'items' => [
                    'MNU0000001' => 6,
                    'MNU0000002' => 4,
                    'MNU0000004' => 8,
                ],
            ],
            [
                'id' => 'TRXDUM0002',
                'date' => now()->subDays(1)->toDateString(),
                'items' => [
                    'MNU0000001' => 10,
                    'MNU0000002' => 7,
                    'MNU0000003' => 5,
                    'MNU0000005' => 12,
                ],
            ],
        ];

        DB::transaction(function () use ($sales, $menus, $kasir) {
            foreach ($sales as $saleIndex => $sale) {
                $subtotal = 0.0;

                foreach ($sale['items'] as $menuId => $quantity) {
                    if (!$menus->has($menuId)) {
                        continue;
                    }

                    $menu = $menus[$menuId];
                    $subtotal += (float) $menu->Price * $quantity;
                }

                Transaction::updateOrCreate(
                    ['TransactionID' => $sale['id']],
                    [
                        'UserID' => $kasir->UserID,
                        'TransactionDate' => $sale['date'],
                        'DiscountID' => null,
                        'DiscountType' => '',
                        'DiscountAmount' => 0,
                        'DiscountReason' => 'Data transaksi fiktif untuk pengujian prediksi',
                        'SubTotal' => $subtotal,
                        'TotalAmount' => $subtotal,
                        'PaymentMethod' => 'cash',
                    ]
                );

                $detailIndex = 1;
                foreach ($sale['items'] as $menuId => $quantity) {
                    if (!$menus->has($menuId)) {
                        continue;
                    }

                    $menu = $menus[$menuId];
                    $detailId = 'DT' . str_pad((string) ($saleIndex + 1), 2, '0', STR_PAD_LEFT) . str_pad((string) $detailIndex, 2, '0', STR_PAD_LEFT);

                    TransactionDetail::updateOrCreate(
                        ['DetailID' => $detailId],
                        [
                            'TransactionID' => $sale['id'],
                            'MenuID' => $menuId,
                            'DiscountID' => null,
                            'Quantity' => $quantity,
                            'Price' => (float) $menu->Price,
                            'DiscountAmount' => 0,
                            'SubtotalPrice' => (float) $menu->Price * $quantity,
                        ]
                    );

                    $detailIndex++;
                }

                $usageByStock = [];
                foreach ($sale['items'] as $menuId => $menuQuantity) {
                    $recipes = Recipe::where('MenuID', $menuId)->get();

                    foreach ($recipes as $recipe) {
                        $usageByStock[$recipe->StockID]
                            = (float) ($usageByStock[$recipe->StockID] ?? 0)
                            + ((float) $recipe->Quantity * (float) $menuQuantity);
                    }
                }

                foreach ($usageByStock as $stockId => $quantity) {
                    $logId = 'DUM' . ($saleIndex + 1) . substr($stockId, 7, 3);

                    StockLog::updateOrCreate(
                        ['LogID' => $logId],
                        [
                            'StockID' => $stockId,
                            'Type' => 'usage',
                            'Quantity' => $quantity,
                            'LogDate' => $sale['date'],
                            'InDate' => $sale['date'],
                            'ExpDate' => $sale['date'],
                        ]
                    );
                }
            }
        });

        $this->command->info('Berhasil membuat transaksi fiktif untuk dua hari terakhir.');
    }
}
