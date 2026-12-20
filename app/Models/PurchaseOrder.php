<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
    public const DRAFT = 'draft';
    public const SENT = 'sent';
    public const PARTIALLY_RECEIVED = 'partially_received';
    public const RECEIVED = 'received';
    public const CLOSED = 'closed';
    public const CANCELLED = 'cancelled';

    protected $fillable = [
        'po_number', 'supplier_id', 'status', 'currency', 'order_date',
        'expected_date', 'notes', 'created_by', 'sent_at', 'closed_at',
    ];

    protected $casts = [
        'order_date' => 'date:Y-m-d',
        'expected_date' => 'date:Y-m-d',
        'sent_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items()
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }
}
