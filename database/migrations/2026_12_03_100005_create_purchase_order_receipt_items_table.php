<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePurchaseOrderReceiptItemsTable extends Migration
{
    public function up()
    {
        Schema::create('purchase_order_receipt_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_order_receipt_id');
            $table->unsignedBigInteger('purchase_order_item_id');
            $table->decimal('received_qty', 12, 3);
            $table->decimal('actual_unit_cost', 12, 2);
            $table->timestamps();
            $table->index('purchase_order_receipt_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('purchase_order_receipt_items');
    }
}
