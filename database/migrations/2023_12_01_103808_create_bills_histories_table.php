<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBillsHistoriesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('bills_histories', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('cabinet_id');
            $table->foreign('cabinet_id')->references('id')->on('cabinets');

            $table->bigInteger('coupon_id')->nullable();
            $table->foreign('coupon_id')->references('id')->on('coupons');

            $table->unsignedBigInteger('offer_id')->nullable();
            $table->foreign('offer_id')->references('id')->on('offers');

            $table->unsignedBigInteger('offer_price_id')->nullable();
            $table->foreign('offer_price_id')->references('id')->on('offer_prices');

            $table->unsignedBigInteger('pack_id')->nullable();
            $table->foreign('pack_id')->references('id')->on('packs');

            $table->bigInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users');
            
            $table->string('payment_type')->nullable();
            $table->string('reference_cheque')->nullable();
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
        Schema::dropIfExists('bills_histories');
    }
}
