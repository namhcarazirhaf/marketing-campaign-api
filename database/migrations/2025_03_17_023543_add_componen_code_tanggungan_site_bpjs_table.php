<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddComponenCodeTanggunganSiteBpjsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('site_bpjs', function (Blueprint $table) {
            $table->dropColumn('config_code');
            $table->string('componen_code')->nullable();
            $table->string('tipe_potongan')->nullable();
            $table->tinyInteger('bpjs_tanggungan')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('site_bpjs', function (Blueprint $table) {
            $table->string('config_code')->nullable(); 
            $table->dropColumn('componen_code');     
            $table->dropColumn('bpjs_tanggungan');     
            $table->dropColumn('tipe_potongan');     
        });
    }
}
