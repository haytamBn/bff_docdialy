<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSupportRequestsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('support_requests', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->enum('status', ['open', 'in_progress', 'closed'])->default('open');
            $table->enum('category', [
                'technical_issues',
                'usage_questions',
                'account_issues',
                'feedback_and_improvements',
                'billing_and_subscription',
                'general_support'
            ])->default('technical_issues');
            $table->enum('priority', ['low', 'medium', 'high'])->default('medium');
            $table->string('tenant_id')->nullable();
            $table->string('tenant_doctor_id')->nullable();
            $table->string('object')->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('assigned_to')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('support_requests');
    }
}
