<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTenantAdminLastLoginsTable extends Migration
{
    /**
     * Run the migrations.
     * Central table for cron project: one row per tenant admin, last_login_at synced from tenant on login.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('tenant_admin_last_logins', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('tenant_id', 36)->index();
            $table->string('cabinet_name')->nullable();
            $table->string('admin_email');
            $table->string('admin_first_name')->nullable();
            $table->string('admin_last_name')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'admin_email']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('tenant_admin_last_logins');
    }
}
