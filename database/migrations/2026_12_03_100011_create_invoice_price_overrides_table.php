<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateInvoicePriceOverridesTable extends Migration
{
    public function up()
    {
        Schema::create('invoice_price_overrides', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('invoice_item_id');
            $table->decimal('original_price', 9, 2);
            $table->decimal('applied_price', 9, 2);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->text('reason')->nullable();
            $table->timestamps();
            $table->index('invoice_item_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('invoice_price_overrides');
    }
}
