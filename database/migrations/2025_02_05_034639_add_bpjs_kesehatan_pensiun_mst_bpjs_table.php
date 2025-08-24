<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddBpjsKesehatanPensiunMstBpjsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('mst_bpjs', function (Blueprint $table) {
            $table->decimal('bpjsp_persen', 10, 4)->nullable();
            $table->decimal('bpjsk_persen', 10, 4)->nullable();
            $table->decimal('bpjsp_maks', 15)->nullable();
            $table->decimal('bpjsk_maks', 15)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('mst_bpjs', function (Blueprint $table) {
            $table->dropColumn('bpjsp_persen');
            $table->dropColumn('bpjsk_persen');
            $table->dropColumn('bpjsp_maks');
            $table->dropColumn('bpjsk_maks');
        });
    }
}
