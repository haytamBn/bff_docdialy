<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSubscriptionPacksTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('subscription_packs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('cabinet_id');
            $table->bigInteger('subscription_id')->nullable();
            $table->bigInteger('pack_id');
            $table->bigInteger('start_date')->nullable();
            $table->biginteger('end_date')->nullable();
            $table->string('unit')->nullable();
            $table->float('pack_limit')->default(0);
            $table->float('price',6, 2);
            $table->boolean('isActive')->default(1);
            $table->softDeletes();
            $table->timestamps();
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('pack_id')->references('id')->on('packs')->onUpdate('cascade')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('subscription_packs');
    }
}
