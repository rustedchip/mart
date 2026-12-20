<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TagBatchItem extends Model
{
    protected $fillable = ['tag_batch_id', 'product_id', 'tag_count'];

    public function product()
    {
        return $this->belongsTo(InventoryProduct::class, 'product_id');
    }
}
