<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TagBatch extends Model
{
    public const OPEN = 'open';
    public const PRINTED = 'printed';
    public const CLEARED = 'cleared';

    protected $fillable = ['user_id', 'name', 'status', 'printed_at'];

    public function items()
    {
        return $this->hasMany(TagBatchItem::class);
    }
}
