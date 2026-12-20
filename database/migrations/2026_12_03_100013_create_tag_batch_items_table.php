<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTagBatchItemsTable extends Migration
{
    public function up()
    {
        Schema::create('tag_batch_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tag_batch_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedInteger('tag_count')->default(1);
            $table->timestamps();
            $table->unique(['tag_batch_id', 'product_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('tag_batch_items');
    }
}
