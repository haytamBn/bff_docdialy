<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCentralSharedDocumentsTable extends Migration
{
    public function up(): void
    {
        Schema::create('central_shared_documents', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('central_patient_id')->index()->nullable();
            $table->uuid('central_doctor_id')->index()->nullable();
            $table->string('central_doctor_tenant_id')->index()->nullable();

            $table->unsignedBigInteger('central_patient_document_id')->index()->nullable();
            $table->string('tenant_id')->index()->nullable();
            $table->unsignedBigInteger('tenant_patient_id')->index()->nullable();
            $table->unsignedBigInteger('tenant_document_id')->index()->nullable();
            $table->boolean('is_temp')->default(false);
            $table->string('document_path')->nullable();
            $table->string('document_name')->nullable();
            $table->bigInteger('shared_at')->nullable();

            $table->enum('shared_with', ['doctor', 'patient'])->default('doctor')->index();

            $table->uuid('batch_uuid')->nullable()->index();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('central_shared_documents');
    }
}
