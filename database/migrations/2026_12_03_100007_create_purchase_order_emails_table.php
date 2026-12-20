<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePurchaseOrderEmailsTable extends Migration
{
    public function up()
    {
        Schema::create('purchase_order_emails', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_order_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('to_address');
            $table->string('subject');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->index('purchase_order_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('purchase_order_emails');
    }
}
