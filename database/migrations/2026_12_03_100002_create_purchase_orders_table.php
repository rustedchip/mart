<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePurchaseOrdersTable extends Migration
{
    public function up()
    {
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('po_number', 20)->unique();
            $table->unsignedBigInteger('supplier_id');
            $table->string('status', 20)->default('draft');
            $table->string('currency', 3)->nullable();
            $table->date('order_date')->nullable();
            $table->date('expected_date')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->index(['supplier_id', 'status']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('purchase_orders');
    }
}
