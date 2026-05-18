<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddLangBatchUuidToNotificationTable extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->enum('lang', ['fr', 'en', 'ar', 'dr'])->default('fr')->after('content');
            $table->uuid('batch_uuid')->nullable()->after('lang')->index();
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropColumn(['lang', 'batch_uuid']);
        });
    }
}
