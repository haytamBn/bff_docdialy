<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPrimaryKeyToProfilesSuperSpecialities extends Migration
{
    public function up(): void
    {
        Schema::table('profiles_super_specialities', function (Blueprint $table) {
            $table->primary(['profile_id', 'super_speciality_id']);
        });
    }

    public function down(): void
    {
        Schema::table('profiles_super_specialities', function (Blueprint $table) {
            $table->dropPrimary();
        });
    }
}
