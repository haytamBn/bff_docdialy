<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class AddDocumentsEnumsToNotifications extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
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

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::statement('ALTER TABLE notifications DROP CONSTRAINT IF EXISTS notifications_type_check');

        DB::statement("ALTER TABLE notifications ADD CONSTRAINT notifications_type_check 
            CHECK (type IN (
                'appointment',
                'message',
                'push_notification',
                'other'
            ))");
    }
}
