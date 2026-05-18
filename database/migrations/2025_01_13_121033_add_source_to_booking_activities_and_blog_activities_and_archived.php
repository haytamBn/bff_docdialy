<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSourceToBookingActivitiesAndBlogActivitiesAndArchived extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('booking_activities', function (Blueprint $table) {
            $table->enum('source', ['website', 'mobile', 'erp', 'backoffice', 'other'])->index()->default('website');
        });

        Schema::table('blog_activities', function (Blueprint $table) {
            $table->enum('source', ['website', 'mobile', 'erp', 'backoffice', 'other'])->index()->default('website');
        });

        Schema::table('archived_booking_activities', function (Blueprint $table) {
            $table->enum('source', ['website', 'mobile', 'erp', 'backoffice', 'other'])->index()->default('website');
        });

        Schema::table('booking_activity_counts', function (Blueprint $table) {
            $table->enum('source', ['website', 'mobile', 'erp', 'backoffice', 'other'])->index()->default('website');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('booking_activities', function (Blueprint $table) {
            $table->dropColumn(['source']);
        });

        Schema::table('blog_activities', function (Blueprint $table) {
            $table->dropColumn(['source']);
        });

        Schema::table('archived_booking_activities', function (Blueprint $table) {
            $table->dropColumn(['source']);
        });

        Schema::table('booking_activity_counts', function (Blueprint $table) {
            $table->dropColumn(['source']);
        });
    }
}
