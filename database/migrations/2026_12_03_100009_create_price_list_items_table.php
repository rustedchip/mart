<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePriceListItemsTable extends Migration
{
    public function up()
    {
        Schema::create('price_list_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('price_list_id');
            $table->unsignedBigInteger('product_id');
            $table->decimal('price', 9, 2);
            $table->decimal('min_quantity', 12, 3)->default(1);
            $table->date('valid_from')->nullable();
            $table->date('valid_to')->nullable();
            $table->timestamps();
            $table->unique(['price_list_id', 'product_id', 'min_quantity', 'valid_from'], 'price_list_items_unique');
        });
    }

    public function down()
    {
        Schema::dropIfExists('price_list_items');
    }
}
