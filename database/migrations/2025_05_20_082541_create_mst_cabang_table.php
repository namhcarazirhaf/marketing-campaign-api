<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateMstCabangTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('mst_cabang', function (Blueprint $table) {
            $table->increments('id');
            $table->string('cabang_code');
            $table->string('area_code');
            $table->string('cabang_name');
            $table->tinyInteger('cabang_status');

           // audit management
           $table->bigInteger('created_by');
           $table->bigInteger('updated_by')->nullable();
           $table->bigInteger('deleted_by')->nullable();
           $table->timestamps();
           $table->timestamp('deleted_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('mst_cabang');
    }
}
