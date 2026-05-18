<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMedicalDocumentCategoriesTable extends Migration
{
    public function up(): void
    {
        Schema::create('medical_document_categories', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name_ar')->nullable();
            $table->string('name_fr')->nullable();
            $table->string('name_en')->nullable();
            $table->text('description')->nullable();
            $table->string('is_active')->default(1);
            $table->string('file_name')->nullable();
            $table->text('path')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_document_categories');
    }
}
