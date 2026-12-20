<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrderReceiptItem extends Model
{
    protected $fillable = ['purchase_order_receipt_id', 'purchase_order_item_id', 'received_qty', 'actual_unit_cost'];

    protected $casts = [
        'received_qty' => 'decimal:3',
        'actual_unit_cost' => 'decimal:2',
    ];
}
