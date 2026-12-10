<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Recipe;
use App\Models\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RecipeController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));

        $menus = Menu::query()
            ->withCount('recipes')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($where) use ($search) {
                    $where->where('Name', 'like', '%' . $search . '%')
                        ->orWhere('MenuID', 'like', '%' . $search . '%');
                });
            })
            ->orderBy('Name')
            ->paginate(20)
            ->appends(['search' => $search]);

        return view('recipes.index', compact('menus', 'search'));
    }

    public function edit(string $menuId)
    {
        $menu = Menu::with(['recipes.stock'])->findOrFail($menuId);
        $stocks = Stock::orderBy('Name')->get();

        return view('recipes.edit', compact('menu', 'stocks'));
    }

    public function update(Request $request, string $menuId)
    {
        $menu = Menu::findOrFail($menuId);

        $validated = $request->validate([
            'ingredients' => ['nullable', 'array'],
            'ingredients.*.stock_id' => ['required', 'exists:Stocks,StockID'],
            'ingredients.*.quantity' => ['required', 'numeric', 'gt:0'],
        ], [
            'ingredients.*.stock_id.required' => 'Pilih bahan stok.',
            'ingredients.*.stock_id.exists' => 'Bahan stok tidak valid.',
            'ingredients.*.quantity.required' => 'Jumlah bahan wajib diisi.',
            'ingredients.*.quantity.gt' => 'Jumlah bahan harus lebih dari 0.',
        ]);

        $ingredients = $validated['ingredients'] ?? [];
        $stockIds = array_column($ingredients, 'stock_id');

        if (count($stockIds) !== count(array_unique($stockIds))) {
            return back()->withInput()->with('error', 'Satu bahan tidak boleh dipilih lebih dari satu kali.');
        }

        DB::transaction(function () use ($menu, $ingredients) {
            Recipe::where('MenuID', $menu->MenuID)->delete();

            foreach ($ingredients as $ingredient) {
                Recipe::create([
                    'RecipeID' => $this->generateRecipeId(),
                    'MenuID' => $menu->MenuID,
                    'StockID' => $ingredient['stock_id'],
                    'Quantity' => $ingredient['quantity'],
                ]);
            }
        });

        return redirect()->route('recipes.edit', $menu->MenuID)
            ->with('success', 'Resep menu berhasil diperbarui.');
    }

    public function destroy(string $recipeId)
    {
        $recipe = Recipe::with('menu')->findOrFail($recipeId);
        $menuId = $recipe->MenuID;
        $recipe->delete();

        return redirect()->route('recipes.edit', $menuId)
            ->with('success', 'Bahan berhasil dihapus dari resep.');
    }

    private function generateRecipeId(): string
    {
        do {
            $id = 'REC' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 7));
        } while (Recipe::whereKey($id)->exists());

        return $id;
    }
}
