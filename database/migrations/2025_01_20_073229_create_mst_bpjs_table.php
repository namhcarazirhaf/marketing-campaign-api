<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateMstBpjsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('mst_bpjs', function (Blueprint $table) {
            $table->increments('id');
            $table->string('bpjs_code')->unique();
            $table->string('bpjs_name');
            $table->decimal('bpjs_jht', 10, 4)->nullable();
            $table->decimal('bpjs_jkk', 10, 4)->nullable();
            $table->decimal('bpjs_jkm', 10, 4)->nullable();
            $table->integer('bpjs_tahun');
            $table->tinyInteger('bpjs_status')->default(1);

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
        Schema::dropIfExists('mst_bpjs');
    }
}
