<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddProfileInformationsToCentralDoctors extends Migration
{
    public function up(): void
    {
        Schema::table('central_doctors', function (Blueprint $table) {
            $table->jsonb('booking_json')->nullable();
            $table->jsonb('avatar_json')->nullable(); // done
            $table->jsonb('appointment_types_json')->nullable(); // done
            $table->jsonb('care_acts_json')->nullable(); //done
            $table->jsonb('profile_json')->nullable(); // done
            $table->jsonb('profile_certifications_json')->nullable(); // done
            $table->jsonb('profile_conventions_json')->nullable(); // done
            $table->jsonb('profile_languages_json')->nullable(); // done
            $table->jsonb('profile_other_places_json')->nullable(); // done
            $table->jsonb('profile_super_specialities_json')->nullable(); // done
            $table->jsonb('profile_documents_json')->nullable(); // done

        });
    }

    public function down(): void
    {
        Schema::table('central_doctors', function (Blueprint $table) {
            $table->dropColumn([
                'booking_json',
                'avatar_json',
                'appointment_types_json',
                'care_acts_json',
                'profile_json',
                'profile_certifications_json',
                'profile_conventions_json',
                'profile_languages_json',
                'profile_super_specialities_json',
                'profile_other_places_json',
                'profile_documents_json'
            ]);
        });
    }
}
