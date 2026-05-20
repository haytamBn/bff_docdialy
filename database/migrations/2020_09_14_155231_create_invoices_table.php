<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateInvoicesTable extends Migration
{ 
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->bigInteger('cabinet_id');
            $table->enum('status',['pending','canceled','paid'])->default('pending');
            $table->bigInteger('coupon_id')->nullable();
            $table->float('discount', 6, 2)->default(0);
            $table->float('subtotal', 6, 2)->default(0);
            $table->float('total_tax', 6, 2)->default(0);
            $table->float('total', 6, 2)->default(0);
            $table->string('reference')->unique();
            $table->softDeletes();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('invoices');
    }
}
