<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateVisitTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('visit', function (Blueprint $table) {
            $table->increments('id');
            $table->bigInteger('users_id');
            $table->string('outlet_code');
            $table->string('target_code', 50);
            $table->date('visit_date')->nullable();
            $table->time('visit_time_in')->nullable();
            $table->string('visit_latitude_in', 50)->nullable();
            $table->string('visit_longitude_in', 50)->nullable();
            $table->string('images_visit_in', 512)->nullable();
            $table->time('visit_time_out')->nullable();
            $table->string('visit_longitude_out', 50)->nullable();
            $table->string('visit_latitude_out', 50)->nullable();
            $table->string('images_visit_out', 512)->nullable();
            $table->string('keterangan', 100)->nullable();
            $table->string('activity', 100)->nullable();
            $table->string('pic_outlet', 100)->nullable();
            $table->string('total_visit')->nullable();
            $table->string('status_kehadiran', 100)->nullable();
            $table->string('persentase', 5, 2)->nullable();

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
        Schema::dropIfExists('visit');
    }
}
