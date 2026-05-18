<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCategoryParapharmacyMedicinesToPrescriptionTemplatesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('prescription_templates', function (Blueprint $table) {
            DB::transaction(function () {
                DB::statement('ALTER TABLE prescription_templates DROP CONSTRAINT prescription_templates_category_check;');
                DB::statement('ALTER TABLE prescription_templates ADD CONSTRAINT prescription_templates_category_check CHECK (category::TEXT = ANY (ARRAY[\'biologies\'::CHARACTER VARYING,\'exams\'::CHARACTER VARYING,\'medicines\'::CHARACTER VARYING,\'endoscopies\'::CHARACTER VARYING,\'explorations\'::CHARACTER VARYING,\'endoscopies\'::CHARACTER VARYING,\'anapaths\'::CHARACTER VARYING,\'other\'::CHARACTER VARYING,\'parapharmacies\'::CHARACTER VARYING,\'parapharmacy_medicines\'::CHARACTER VARYING]::TEXT[]))');
            });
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
