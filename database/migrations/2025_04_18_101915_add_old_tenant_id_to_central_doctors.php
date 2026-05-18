<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddOldTenantIdToCentralDoctors extends Migration
{
    public function up(): void
    {
        Schema::table('central_doctors', function (Blueprint $table) {
            $table->string('old_tenant_id')->nullable();
            $table->string('old_tenant_doctor_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('central_doctors', function (Blueprint $table) {
            $table->dropColumn(['old_tenant_id', 'old_tenant_doctor_id']);
        });
    }
}
