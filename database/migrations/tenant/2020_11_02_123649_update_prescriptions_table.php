<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdatePrescriptionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->renameColumn('midicines', 'medicines');
            $table->text('exams_html')->nullable();
            $table->text('medicines_html')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->renameColumn('medicines', 'midicines');
            $table->dropColumn('exams_html');
            $table->dropColumn('medicines_html');
        });
    }
}
