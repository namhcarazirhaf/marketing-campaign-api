<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateMstBankTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('mst_bank', function (Blueprint $table) {
            $table->increments('id');
            $table->string('bi_code', 20);
            $table->string('rtgs_code', 100);
            $table->string('bank_name', 512);
            $table->string('branch_name', 20)->nullable();
            $table->string('bank_city')->nullable();
            $table->tinyInteger('skn_status')->default(1);
            $table->tinyInteger('bank_status')->default(1);            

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
        Schema::dropIfExists('mst_bank');
    }
}