<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddVaccintationTypeToNotificationsTable extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            DB::statement('ALTER TABLE notifications DROP CONSTRAINT IF EXISTS notifications_type_check');

            DB::statement("ALTER TABLE notifications ADD CONSTRAINT notifications_type_check 
                CHECK (type IN (
                    'appointment',
                    'message',
                    'push_notification',
                    'other',
                    'document',
                    'increase_storage',
                    'vaccination'
                ))");
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            DB::statement('ALTER TABLE notifications DROP CONSTRAINT IF EXISTS notifications_type_check');

            DB::statement("ALTER TABLE notifications ADD CONSTRAINT notifications_type_check 
            CHECK (type IN (
                'appointment',
                'message',
                'push_notification',
                'other',
                'document',
                'increase_storage'
            ))");
        });
    }
}
