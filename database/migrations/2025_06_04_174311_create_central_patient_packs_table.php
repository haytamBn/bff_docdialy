<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCentralPatientPacksTable extends Migration
{
    public function up(): void
    {
        Schema::create('central_patient_packs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('unit');
            $table->bigInteger('pack_object_id');
            $table->integer('pack_limit');
            $table->float('price', 8, 2);
            $table->integer('duration')->nullable();
            $table->boolean('is_customized')->default(0);
            $table->boolean('is_active')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('pack_object_id')->references('id')->on('pack_objects')->onUpdate('cascade')->onDelete('cascade');

        });

        Schema::create('central_patient_pack_usages', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('central_patient_id');
            $table->bigInteger('central_patient_pack_id');
            $table->bigInteger('start_date')->nullable();
            $table->biginteger('end_date')->nullable();
            $table->string('unit')->nullable();
            $table->float('pack_limit')->default(0);
            $table->float('price', 8, 2);
            $table->boolean('is_active')->default(1);
            $table->softDeletes();
            $table->timestamps();
            $table->foreign('central_patient_id')->references('id')->on('central_patients')->onUpdate('cascade')->onDelete('cascade');
            $table->foreign('central_patient_pack_id')->references('id')->on('central_patient_packs')->onUpdate('cascade')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('central_patient_pack_usages');
        Schema::dropIfExists('central_patient_packs');
    }
}
