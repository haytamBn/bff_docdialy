<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCabinetBehaviorMlTables extends Migration
{
    public function up()
    {
        Schema::create('cabinet_behavior_features', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('cabinet_id');
            $table->integer('total_invoices')->default(0);
            $table->integer('paid_invoices')->default(0);
            $table->integer('overdue_invoices')->default(0);
            $table->decimal('total_invoiced_amount', 12, 2)->default(0);
            $table->decimal('total_paid_amount', 12, 2)->default(0);
            $table->decimal('unpaid_amount', 12, 2)->default(0);
            $table->decimal('on_time_payment_rate', 5, 2)->default(0);
            $table->decimal('average_payment_delay_days', 8, 2)->default(0);
            $table->decimal('max_payment_delay_days', 8, 2)->default(0);
            $table->integer('reminder_count')->default(0);
            $table->decimal('overdue_rate', 5, 2)->default(0);
            $table->decimal('payment_completion_rate', 5, 2)->default(0);
            $table->string('rule_based_classification')->nullable();
            $table->timestamp('calculated_at')->nullable();
            $table->timestamps();

            $table->unique('cabinet_id');
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->onDelete('cascade');
        });

        Schema::create('ml_models', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('algorithm')->default('svm');
            $table->string('version')->nullable();
            $table->string('model_path')->nullable();
            $table->json('parameters')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamp('trained_at')->nullable();
            $table->timestamps();
        });

        Schema::create('model_training_runs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('ml_model_id')->nullable();
            $table->integer('training_size')->default(0);
            $table->integer('test_size')->default(0);
            $table->decimal('accuracy', 6, 4)->nullable();
            $table->decimal('precision_score', 6, 4)->nullable();
            $table->decimal('recall_score', 6, 4)->nullable();
            $table->decimal('f1_score', 6, 4)->nullable();
            $table->json('confusion_matrix')->nullable();
            $table->string('status')->default('pending');
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->foreign('ml_model_id')->references('id')->on('ml_models')->onDelete('set null');
        });

        Schema::create('cabinet_classifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('cabinet_id');
            $table->uuid('ml_model_id')->nullable();
            $table->uuid('training_run_id')->nullable();
            $table->string('predicted_class');
            $table->decimal('confidence_score', 6, 4)->nullable();
            $table->json('probabilities')->nullable();
            $table->string('classification_source')->default('rule_based');
            $table->timestamp('classified_at')->nullable();
            $table->timestamps();

            $table->index('predicted_class');
            $table->index('classification_source');
            $table->foreign('cabinet_id')->references('id')->on('cabinets')->onDelete('cascade');
            $table->foreign('ml_model_id')->references('id')->on('ml_models')->onDelete('set null');
            $table->foreign('training_run_id')->references('id')->on('model_training_runs')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::dropIfExists('cabinet_classifications');
        Schema::dropIfExists('model_training_runs');
        Schema::dropIfExists('ml_models');
        Schema::dropIfExists('cabinet_behavior_features');
    }
}
