<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class UpdateSharedWithInCentralSharedDocuments extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('central_shared_documents', function (Blueprint $table) {
            DB::statement('ALTER TABLE central_shared_documents DROP CONSTRAINT IF EXISTS central_shared_documents_shared_with_check');

            DB::statement("ALTER TABLE central_shared_documents ADD CONSTRAINT central_shared_documents_shared_with_check 
                CHECK (shared_with IN (
                    'doctor',
                    'patient',
                    'external_doctor'
                ))");
            });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::statement('ALTER TABLE central_shared_documents DROP CONSTRAINT IF EXISTS central_shared_documents_shared_with_check');

        DB::statement("ALTER TABLE central_shared_documents ADD CONSTRAINT central_shared_documents_shared_with_check 
            CHECK (shared_with IN (
                'doctor',
                'patient'
            ))");
    }
}
