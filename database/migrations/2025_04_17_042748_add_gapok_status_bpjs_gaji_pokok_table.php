<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddGapokStatusBpjsGajiPokokTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('gaji_pokok', function (Blueprint $table) {
            $table->tinyInteger('gapok_status_bpjs')->default(1)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('gaji_pokok', function (Blueprint $table) {
            $table->dropColumn('gapok_status_bpjs');
        });
    }
}
