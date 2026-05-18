<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateExistingColumnPrescriptionTemplatesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('prescription_templates', function (Blueprint $table) {
            $table->text('content')->nullable()->change();
            //$table->text('prescription_items')->nullable()->change();
            //$table->text('selected_items')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('prescription_templates', function (Blueprint $table) {
            //
        });
    }
}
