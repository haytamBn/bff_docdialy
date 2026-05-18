<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFcmTokenToCentralPatientTable extends Migration
{
    public function up(): void
    {
        Schema::table('central_patients', function (Blueprint $table) {
            $table->string('fcm_token')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('central_patients', function (Blueprint $table) {
            $table->dropColumn(['fcm_token']);
        });
    }
}
