<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddKeyToMedicalDocumentCategoriesTable extends Migration
{
    public function up(): void
    {
        Schema::table('medical_document_categories', function (Blueprint $table) {
            $table->string('key')->unique()->after('id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('medical_document_categories', function (Blueprint $table) {
            $table->dropColumn('key');
        });
    }
}
