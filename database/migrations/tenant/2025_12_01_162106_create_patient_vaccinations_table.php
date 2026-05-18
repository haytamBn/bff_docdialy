<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePatientVaccinationsTable extends Migration
{
    public function up(): void
    {
        Schema::create('patient_vaccinations', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('patient_id');
            $table->uuid('user_id');
            $table->unsignedBigInteger('vaccination_id');
            $table->enum('status',
                [
                    'pending', 'done', 'late', 'upcoming', 'not_required', 'refused', 'contraindicated', 'other'
                ])->default('pending');
            $table->text('comment')->nullable();
            $table->bigInteger('injection_date')->nullable();
            $table->bigInteger('expected_date')->nullable();
            $table->string('lot_number')->nullable();
            $table->string('name')->nullable();
            $table->string('manufacturer')->nullable();
            $table->text('description')->nullable();
            $table->integer('threshold')->nullable()->index();
            $table->integer('margin')->nullable()->index();
            $table->integer('age_days')->nullable()->index();
            $table->integer('age_months')->nullable()->index();
            $table->integer('age_years')->nullable()->index();
            $table->enum('gender', ['male', 'female', 'any'])->default('any');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_vaccinations');
    }
}
