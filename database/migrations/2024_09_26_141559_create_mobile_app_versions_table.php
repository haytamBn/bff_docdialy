<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMobileAppVersionsTable extends Migration
{
    public function up(): void
    {
        Schema::create('mobile_app_versions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('version')->index()->nullable();
            $table->enum('os_type', ['ios', 'android', 'windows', 'other'])->index()->default('ios');
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mobile_app_versions');
    }
}
