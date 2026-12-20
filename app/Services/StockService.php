<?php

namespace App\Services;

use App\Models\InventoryTransaction;

class StockService
{
    public static function forProduct($productId): float
    {
        $purchases = (float) InventoryTransaction::where('product_id', $productId)->where('transaction', 'purchase')->sum('quantity');
        $sells = (float) InventoryTransaction::where('product_id', $productId)->where('transaction', 'sell')->sum('quantity');

        return round($purchases - $sells, 3);
    }
}
