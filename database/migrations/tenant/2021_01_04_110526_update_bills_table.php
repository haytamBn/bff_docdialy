<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Bill;

class UpdateBillsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->bigInteger('appointment_id')->default(0);
        });

        $bills = Bill::all();
        if (!is_null($bills) && count($bills) > 0)
            foreach ($bills as $bill) {
                $appointment_id = !is_null($bill->consultation) ? $bill->consultation->appointment_id : -1;
                $bill->appointment_id = $appointment_id;
                $bill->save();
            }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->dropColumn('appointment_id');
        });
    }
}
