<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateNotificationsTable extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('central_appointment_id')->index()->nullable();
            $table->integer('central_chat_room_id')->index()->nullable();
            $table->uuid('central_patient_id')->index()->nullable();
            $table->string('tenant_id')->index()->nullable();
            $table->enum('type', ['appointment', 'message', 'push_notification', 'other'])->index()->default('appointment');
            $table->string('title')->nullable();
            $table->text('content')->nullable();
            $table->boolean('is_read')->default(0);
            $table->boolean('is_visited')->default(0);
            $table->string('push_notifiable_id')->nullable();
            $table->string('push_notifiable_type')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
}
