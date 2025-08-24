<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateMstUmpTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('mst_ump', function (Blueprint $table) {
            $table->increments('id');
            $table->string('ump_code', 20);
            $table->string('ump_provinsi', 50);
            $table->decimal('ump_nilai', 15);
            $table->integer('ump_tahun');
            $table->tinyInteger('ump_status')->default(1);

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
        Schema::dropIfExists('mst_ump', function (Blueprint $table) {
            $table->dropColumn('ump_provinsi');

        });
    }
}
