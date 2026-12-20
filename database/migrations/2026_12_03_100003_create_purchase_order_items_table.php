<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePurchaseOrderItemsTable extends Migration
{
    public function up()
    {
        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_order_id');
            $table->unsignedBigInteger('product_id')->nullable();
            $table->string('name');
            $table->string('barcode')->nullable();
            $table->integer('category_id')->nullable();
            $table->decimal('selling_price', 9, 2)->nullable();
            $table->decimal('ordered_qty', 12, 3);
            $table->decimal('estimated_unit_cost', 12, 2);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->string('sale_unit', 10)->default('unit');
            $table->string('weight_unit', 10)->nullable();
            $table->string('status', 20)->default('open');
            $table->timestamps();
            $table->index('purchase_order_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('purchase_order_items');
    }
}
