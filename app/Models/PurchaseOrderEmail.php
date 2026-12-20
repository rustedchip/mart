<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrderEmail extends Model
{
    protected $fillable = ['purchase_order_id', 'user_id', 'to_address', 'subject', 'sent_at'];

    protected $casts = [
        'sent_at' => 'datetime',
    ];
}
