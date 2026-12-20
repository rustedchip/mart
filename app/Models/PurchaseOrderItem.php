<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrderItem extends Model
{
    public const OPEN = 'open';
    public const PARTIAL = 'partial';
    public const RECEIVED = 'received';
    public const CANCELLED = 'cancelled';

    protected $fillable = [
        'purchase_order_id', 'product_id', 'name', 'barcode', 'category_id',
        'selling_price', 'ordered_qty', 'estimated_unit_cost', 'tax_rate', 'sale_unit', 'weight_unit', 'status',
    ];

    protected $casts = [
        'ordered_qty' => 'decimal:3',
        'estimated_unit_cost' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'tax_rate' => 'decimal:2',
    ];

    public function receiptItems()
    {
        return $this->hasMany(PurchaseOrderReceiptItem::class);
    }

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }
}
