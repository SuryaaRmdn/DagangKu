<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Validation\ValidationException;

class StockService
{
    /**
     * Terapkan perubahan stok + catat jejaknya.
     * Stok negatif ditolak (kebijakan bisnis versi awal).
     * Panggil di dalam DB::transaction dan dengan $product hasil lockForUpdate().
     */
    public static function apply(Product $product, float $change, string $type, ?int $refId, ?float $unitCost, ?string $note = null): void
    {
        $after = round($product->stock + $change, 2);
        if ($after < 0) {
            throw ValidationException::withMessages([
                'stock' => "Stok {$product->name} tidak mencukupi (tersisa " . \App\Support\Fmt::num($product->stock) . " {$product->unit}).",
            ]);
        }

        $product->stock = $after;
        $product->save();

        StockMovement::create([
            'product_id' => $product->id,
            'reference_type' => $type,
            'reference_id' => $refId,
            'quantity_change' => round($change, 2),
            'stock_after' => $after,
            'unit_cost' => $unitCost === null ? null : round($unitCost, 4),
            'note' => $note,
        ]);
    }
}
