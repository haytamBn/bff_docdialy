<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCentralPatientMobileAppVersionsTable extends Migration
{
    public function up(): void
    {
        Schema::create('central_patient_mobile_app_versions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('central_patient_id')->index()->nullable();
            $table->enum('mobile_type', ['ios', 'android', 'windows', 'other'])->index()->default('ios');
            $table->integer('mobile_app_version_id')->index()->nullable();
            $table->string('device_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('central_patient_mobile_app_versions');
    }
}
