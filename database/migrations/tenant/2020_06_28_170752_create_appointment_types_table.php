<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAppointmentTypesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('appointment_types', function (Blueprint $table) {
            $table->increments('id');
            $table->uuid('doctor_id')->nullable(false);
            $table->foreign('doctor_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');
            $table->string('name');
            $table->decimal('price',8, 2)->nullable();
            $table->integer('duration')->nullable();
            $table->string('color')->nullable();
            $table->boolean('isRemote')->default(0);
            $table->boolean('isControle')->default(0);
            $table->boolean('prepaid')->default(0);
            $table->boolean('isModifiable')->default(1);
            $table->boolean('isActive')->default(1);
            $table->boolean('isDefault')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('appointment_types');
    }
}
