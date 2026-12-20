<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePriceChangeLogsTable extends Migration
{
    public function up()
    {
        Schema::create('price_change_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('price_list_item_id');
            $table->decimal('old_price', 9, 2)->nullable();
            $table->decimal('new_price', 9, 2);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();
            $table->index('price_list_item_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('price_change_logs');
    }
}
