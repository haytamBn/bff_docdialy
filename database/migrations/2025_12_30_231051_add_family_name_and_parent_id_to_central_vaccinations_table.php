<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFamilyNameAndParentIdToCentralVaccinationsTable extends Migration
{
    public function up(): void
    {
        Schema::table('central_vaccinations', function (Blueprint $table) {
            $table->string('family_name')->after('name')->nullable();
            $table->unsignedBigInteger('parent_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('central_vaccinations', function (Blueprint $table) {
            $table->dropColumn(['family_name', 'parent_id']);
        });
    }
}
