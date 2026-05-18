<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class UpdateDeviceIdColumnAndCreateDeviceIdsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        DB::statement('ALTER TABLE central_patient_mobile_app_versions ALTER COLUMN device_id TYPE integer USING (device_id::integer)');

        Schema::table('central_patient_mobile_app_versions', function (Blueprint $table) {
            $table->dropColumn('mobile_type');
            $table->integer('device_id')->nullable()->index()->change();
        });

        Schema::create('device_ids', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('device_id')->index()->unique();
            $table->enum('mobile_type', ['ios', 'android', 'windows', 'other'])->index()->default('ios');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::table('central_patient_mobile_app_versions', function (Blueprint $table) {
            $table->string('device_id')->nullable()->change();
            $table->enum('mobile_type', ['ios', 'android', 'windows', 'other'])->index()->default('ios');
        });

        Schema::dropIfExists('device_ids');
    }
}
