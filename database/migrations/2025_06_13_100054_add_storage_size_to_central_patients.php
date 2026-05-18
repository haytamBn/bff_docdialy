<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddStorageSizeToCentralPatients extends Migration
{
    public function up(): void
    {
        Schema::table('central_patients', function (Blueprint $table) {
            $table->float('storage_size')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('central_patients', function (Blueprint $table) {
            $table->dropColumn('storage_size');
        });
    }
}
