<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCentralVaccinationTable extends Migration
{
    public function up(): void
    {
        Schema::create('central_vaccinations', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('manufacturer')->nullable();
            $table->text('description')->nullable();
            $table->integer('threshold')->nullable()->index();
            $table->integer('margin')->nullable()->index();
            $table->integer('age_days')->nullable()->index();
            $table->integer('age_months')->nullable()->index();
            $table->integer('age_years')->nullable()->index();
            $table->enum('gender', ['male', 'female', 'any'])->default('any');
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_system')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('central_vaccinations');
    }
}
