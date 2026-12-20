<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrderReceipt extends Model
{
    protected $fillable = ['purchase_order_id', 'received_at', 'received_by', 'notes'];

    protected $casts = [
        'received_at' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(PurchaseOrderReceiptItem::class);
    }
}
