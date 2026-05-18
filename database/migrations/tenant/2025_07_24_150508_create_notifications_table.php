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
            $table->integer('central_chat_room_id')->index()->nullable();
            $table->uuid('central_patient_id')->index()->nullable();
            $table->unsignedBigInteger('central_shared_document_id')->index()->nullable();
            $table->string('tenant_id')->index()->nullable();
            $table->string('tenant_doctor_id')->index()->nullable();
            $table->enum('type',
                ['appointment', 'message', 'push_notification', 'document', 'other'])->index()->default('document');
            $table->string('title')->nullable();
            $table->text('content')->nullable();
            $table->boolean('is_read')->default(0);
            $table->boolean('is_visited')->default(0);
            $table->string('push_notifiable_id')->nullable();
            $table->string('push_notifiable_type')->nullable();
            $table->enum('lang', ['fr', 'en', 'ar', 'dr'])->default('fr')->after('content');
            $table->uuid('batch_uuid')->nullable()->after('lang')->index();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
}
