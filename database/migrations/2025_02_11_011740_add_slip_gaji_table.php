<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddSlipGajiTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('slip_gaji', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('customer_code');
            $table->bigInteger('users_id');
            $table->string('slip_bulan');
            $table->string('config_code');
            $table->string('config_tipe');
            $table->decimal('slip_nilai', 15)->nullable();
            $table->string('config_status')->default(1);

            // audit management
            $table->bigInteger('created_by');
            $table->bigInteger('updated_by')->nullable();
            $table->bigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->timestamp('deleted_at')->nullable();

            // foreign
            $table->foreign('config_code')->references('config_code')->on('mst_config')->onUpdate('cascade')->onDelete('set null');
            $table->foreign('users_id')->references('id')->on('users')->onUpdate('cascade')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('slip_gaji', function (Blueprint $table) {
            $table->dropColumn('customer_code');

        });
    }
}
