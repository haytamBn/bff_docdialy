<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddViewedDocumentFieldsToCentralPatientDocuments extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('central_patient_documents', function (Blueprint $table) {
            $table->boolean('is_viewed')->default(false);
            $table->timestamp('viewed_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('central_patient_documents', function (Blueprint $table) {
            $table->dropColumn([
                'is_viewed',
                'viewed_at'
            ]);
        });
    }
}
