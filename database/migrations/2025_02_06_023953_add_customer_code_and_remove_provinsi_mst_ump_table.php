<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddCustomerCodeAndRemoveProvinsiMstUmpTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('mst_ump', function (Blueprint $table) {
        $table->dropColumn('ump_provinsi')->nullable();
        $table->dropColumn('ump_code')->nullable();
        $table->string('customer_code', 20)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('mst_ump', function (Blueprint $table) {
        $table->string('ump_provinsi');
        $table->string('ump_code', 20);
        $table->dropColumn('customer_code');
        });
    }
}
