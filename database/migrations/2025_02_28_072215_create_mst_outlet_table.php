<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateMstOutletTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('mst_outlet', function (Blueprint $table) {
            $table->increments('id');
            $table->string('outlet_code');
            $table->string('outlet_name', 125)->nullable();
            $table->string('outlet_address', 512)->nullable();
            $table->string('outlet_owner', 50)->nullable();
            $table->string('outlet_phone', 15)->nullable();
            $table->string('status')->default(0);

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
        Schema::dropIfExists('mst_outlet');
    }
}
