<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddLemburEfektifSlipGajiTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('slip_gaji', function (Blueprint $table) {
            $table->bigInteger('lembur_efektif')->nullable();
            $table->bigInteger('klaim_hari')->nullable();
            $table->string('componen_code')->nullable();
            $table->dropColumn('config_code');
            $table->dropColumn('config_tipe');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('slip_gaji', function (Blueprint $table) {
            $table->dropColumn('lembur_efektif');
            $table->dropColumn('klaim_hari');
            $table->dropColumn('componen_code');
            $table->string('config_code')->nullable();
            $table->string('config_tipe')->nullable();
        });
    }
}
