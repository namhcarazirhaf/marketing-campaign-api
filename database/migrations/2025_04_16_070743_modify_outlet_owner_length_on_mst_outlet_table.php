<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class ModifyOutletOwnerLengthOnMstOutletTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('mst_outlet', function (Blueprint $table) {
            $table->string('outlet_name')->nullable()->change();
            $table->string('outlet_owner')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('mst_outlet', function (Blueprint $table) {
            //
        });
    }
}
