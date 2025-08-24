<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateSlipGajiFinalTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('slip_gaji_final', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('customer_code');
            $table->bigInteger('users_id');
            $table->string('slip_bulan');
            $table->string('config_code');
            $table->string('config_tipe');
            $table->decimal('slip_nilai', 15)->nullable();
            $table->string('slip_status')->default(0);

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
        Schema::dropIfExists('slip_gaji_final');
    }
}
