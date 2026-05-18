<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTokenWidthHeightToConfigTemplateMediaTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('config_template_media', function (Blueprint $table) {
            $table->string('token')->nullable()->after('source');
            $table->string('width')->nullable()->after('token');
            $table->string('height')->nullable()->after('width');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('config_template_media', function (Blueprint $table) {
            $table->dropColumn(['token', 'width', 'height']);
        });
    }
}
