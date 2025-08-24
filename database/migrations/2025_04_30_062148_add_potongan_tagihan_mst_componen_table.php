<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddPotonganTagihanMstComponenTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('mst_componen', function (Blueprint $table) {
            $table->tinyInteger('tagihan_potongan')->default(0)->nullable();
            $table->dropColumn('componen_setting');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('mst_componen', function (Blueprint $table) {
            $table->tinyInteger('componen_setting')->default(0)->nullable();
            $table->dropColumn('tagihan_potongan');
        });
    }
}
