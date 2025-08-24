<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class RemoveBankNameDataRekeningTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('data_rekening', function (Blueprint $table) {
            $table->dropColumn('bank_name');
            $table->dropColumn('customer_code');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('data_rekening', function (Blueprint $table) {
            $table->string('bank_name', 225)->nullable();
            $table->string('customer_code')->nullable();
        });
    }
}
