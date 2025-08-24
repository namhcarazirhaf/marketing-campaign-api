<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddCutOffGajiMstCutOffTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('mst_cutoff', function (Blueprint $table) {
        $table->integer('cutoff_gaji')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('mst_cutoff', function (Blueprint $table) {
        $table->dropColumn('cutoff_gaji');
        });
    }
}
