    <?php

    use Illuminate\Database\Migrations\Migration;
    use Illuminate\Database\Schema\Blueprint;
    use Illuminate\Support\Facades\Schema;

    class AddedTypeEnumInAntecedentsTable extends Migration
    {
        /**
         * Run the migrations.
         *
         * @return void
         */
        public function up()
        {
            Schema::table('antecedents', function (Blueprint $table) {
                DB::transaction(function () {
                    DB::statement('ALTER TABLE antecedents DROP CONSTRAINT IF EXISTS antecedents_type_check;');
                    DB::statement('ALTER TABLE antecedents ADD CONSTRAINT antecedents_type_check CHECK (type::TEXT = ANY (ARRAY[\'\'::CHARACTER VARYING,\'medical_background\'::CHARACTER VARYING,\'surgical_history\'::CHARACTER VARYING,\'family_history\'::CHARACTER VARYING,\'obstetric_history\'::CHARACTER VARYING]::TEXT[]))');
                });
            });
        }

        /**
         * Reverse the migrations.
         *
         * @return void
         */
        public function down()
        {
            Schema::table('antecedents', function (Blueprint $table) {
                //
            });
        }
    }
