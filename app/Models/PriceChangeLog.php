<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PriceChangeLog extends Model
{
    protected $fillable = ['price_list_item_id', 'old_price', 'new_price', 'user_id'];

    protected $casts = [
        'old_price' => 'decimal:2',
        'new_price' => 'decimal:2',
    ];
}
