<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTagPrintLogsTable extends Migration
{
    public function up()
    {
        Schema::create('tag_print_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tag_batch_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('tag_size', 20)->nullable();
            $table->unsignedInteger('total_tags');
            $table->timestamp('printed_at');
            $table->timestamps();
            $table->index('tag_batch_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('tag_print_logs');
    }
}
