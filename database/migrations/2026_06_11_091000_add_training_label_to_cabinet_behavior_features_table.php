<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTrainingLabelToCabinetBehaviorFeaturesTable extends Migration
{
    public function up()
    {
        Schema::table('cabinet_behavior_features', function (Blueprint $table) {
            $table->string('training_label')->nullable()->after('rule_based_classification');
            $table->index('training_label');
        });
    }

    public function down()
    {
        Schema::table('cabinet_behavior_features', function (Blueprint $table) {
            $table->dropIndex(['training_label']);
            $table->dropColumn('training_label');
        });
    }
}
