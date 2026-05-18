<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSoftDeleteToCustomMedecinesAndCustomParapharmaciesTables extends Migration
{
    public function up(): void
    {
        Schema::table('custom_medecines', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('custom_parapharmacies', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('custom_medecines', function (Blueprint $table) {
            $table->dropColumn('deleted_at');
        });

        Schema::table('custom_parapharmacies', function (Blueprint $table) {
            $table->dropColumn('deleted_at');
        });
    }
}
