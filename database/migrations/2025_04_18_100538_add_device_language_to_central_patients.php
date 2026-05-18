<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDeviceLanguageToCentralPatients extends Migration
{
    public function up(): void
    {
        Schema::table('central_patients', function (Blueprint $table) {
            $table->enum('device_language', ['en', 'fr', 'ar', 'dr'])->index()->default('fr');
        });
    }

    public function down(): void
    {
        Schema::table('central_patients', function (Blueprint $table) {
            $table->dropColumn('device_language');
        });
    }
}
