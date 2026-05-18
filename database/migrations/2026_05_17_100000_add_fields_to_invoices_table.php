<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class AddFieldsToInvoicesTable extends Migration
{
    public function up()
    {
        // Drop check constraint if exists for postgres enum simulation
        DB::statement("ALTER TABLE invoices DROP CONSTRAINT IF EXISTS invoices_status_check");

        Schema::table('invoices', function (Blueprint $table) {
            $table->date('due_date')->nullable();
            $table->string('status')->default('pending')->change();
        });
    }

    public function down()
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('due_date');
        });
    }
}
