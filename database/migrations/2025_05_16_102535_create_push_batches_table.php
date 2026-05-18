<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePushBatchesTable extends Migration
{
    public function up(): void
    {
        Schema::create('push_batches', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->enum('gender', ['male', 'female', 'all'])->default('all')->index();
            $table->string('title_fr')->nullable();
            $table->string('title_en')->nullable();
            $table->string('title_ar')->nullable();
            $table->string('title_dr')->nullable();
            $table->text('content_fr')->nullable();
            $table->text('content_en')->nullable();
            $table->text('content_ar')->nullable();
            $table->text('content_dr')->nullable();
            $table->enum('language_strategy', ['user_preference', 'force_single'])->default('user_preference');
            $table->enum('forced_language', ['fr', 'en', 'ar', 'dr'])->nullable();
            $table->enum('status', ['pending', 'in_progress', 'completed', 'failed'])->default('pending')->index();
            $table->bigInteger('sent_at')->nullable();
            $table->bigInteger('scheduled_at')->nullable();
            $table->unsignedBigInteger('error_count')->default(0);
            $table->jsonb('central_patient_ids')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_batches');
    }
}
