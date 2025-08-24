<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddBpjsKaryawanMstBpjsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('mst_bpjs', function (Blueprint $table) {
            $table->decimal('bpjst_persen_karyawan', 10, 4)->nullable();
            $table->decimal('bpjsk_persen_karyawan', 10, 4)->nullable();
            $table->decimal('bpjsp_persen_karyawan', 10, 4)->nullable();
            });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('mst_bpjs', function (Blueprint $table) {
           
            $table->dopColumn('bpjst_persen_karyawan');
            $table->dopColumn('bpjsk_persen_karyawan');
            $table->dopColumn('bpjsp_persen_karyawan');
            
        });
    }
}
