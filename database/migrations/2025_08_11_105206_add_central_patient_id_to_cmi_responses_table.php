<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCentralPatientIdToCmiResponsesTable extends Migration
{
    public function up(): void
    {
        Schema::table('cmi_responses', function (Blueprint $table) {
            $table->uuid('central_patient_id')->index()->nullable();
            $table->bigInteger('cabinet_id')->nullable()->change();
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->uuid('central_patient_id')->index()->nullable();
            $table->bigInteger('cabinet_id')->nullable()->change();
        });

        Schema::table('invoice_lines', function (Blueprint $table) {
            DB::transaction(function () {
                DB::statement('ALTER TABLE invoice_lines DROP CONSTRAINT invoice_lines_category_check;');
                DB::statement('ALTER TABLE invoice_lines ADD CONSTRAINT invoice_lines_category_check CHECK (category::TEXT = ANY (ARRAY[\'offer\'::CHARACTER VARYING,\'pack\'::CHARACTER VARYING,\'central_patient_pack\'::CHARACTER VARYING]::TEXT[]))');
            });
        });
    }

    public function down(): void
    {
        Schema::table('cmi_responses', function (Blueprint $table) {
            $table->bigInteger('cabinet_id')->nullable(false)->change();
            $table->dropColumn('central_patient_id');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->bigInteger('cabinet_id')->nullable(false)->change();
            $table->dropColumn('central_patient_id');
        });
    }
}
