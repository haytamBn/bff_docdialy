<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePatientInvoiceLinesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('patient_invoice_lines', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('pack_id');
            $table->float('price', 6, 2)->default(0);
            $table->integer('duration')->nullable();
            $table->uuid('patient_invoice_id');
            $table->foreign('patient_invoice_id')->references('id')->on('patient_invoices')->onUpdate('cascade')->onDelete('cascade');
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
        Schema::dropIfExists('patient_invoice_lines');
    }
}
