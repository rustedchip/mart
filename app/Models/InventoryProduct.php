<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryProduct extends Model
{
    public const SALE_UNITS = ['unit', 'weight'];

    public function isWeight(): bool
    {
        return $this->sale_unit === 'weight';
    }

    public function quantityError(float $quantity): ?string
    {
        if ($quantity <= 0) {
            return 'quantity-positive';
        }

        if ($this->isWeight()) {
            return round($quantity, 3) == $quantity ? null : 'quantity-three-decimals';
        }

        return floor($quantity) == $quantity ? null : 'quantity-whole';
    }

    public function transactions()
    {
        return $this->hasMany('App\Models\InventoryTransaction','product_id','id');
    }

    public function category()
    {
        return $this->hasOne('App\Models\InventoryCategory','id','category_id');
    }
   
    
}
