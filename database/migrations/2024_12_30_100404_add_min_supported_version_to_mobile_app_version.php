<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMinSupportedVersionToMobileAppVersion extends Migration
{
    public function up(): void
    {
        Schema::table('mobile_app_versions', function (Blueprint $table) {
            $table->string('min_supported_version')->index()->nullable();
            $table->timestamp('grace_period_end')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('mobile_app_versions', function (Blueprint $table) {
            $table->dropColumn(['min_supported_version', 'grace_period_end']);
        });
    }
}
