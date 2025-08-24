<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateMorningMeetingTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('morning_meeting', function (Blueprint $table) {
            $table->increments('id');
            $table->bigInteger('users_id');
            $table->date('mm_date')->nullable();
            $table->time('mm_time_in')->nullable();
            $table->string('mm_latitude_in', 50)->nullable();
            $table->string('mm_longitude_in', 50)->nullable();
            $table->string('images_in', 512)->nullable();
            $table->time('mm_time_out')->nullable();
            $table->string('mm_longitude_out', 50)->nullable();
            $table->string('mm_latitude_out', 50)->nullable();
            $table->string('images_out', 512)->nullable();
            $table->string('status_kehadiran', 100)->nullable();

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
        Schema::dropIfExists('morning_meeting');
    }
}
