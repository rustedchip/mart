<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TagPrintLog extends Model
{
    protected $fillable = ['tag_batch_id', 'user_id', 'tag_size', 'total_tags', 'printed_at'];
}
