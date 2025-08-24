<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateMstTerPph21Table extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('mst_ter_pph21', function (Blueprint $table) {
            $table->increments('id');
            $table->string('kategori')->nullable();
            $table->decimal('tarif_minimal', 20, 2)->unsigned()->nullable();
            $table->decimal('tarif_maksimal', 20, 2)->unsigned()->nullable();
            $table->decimal('tarif_pajak', 10, 4)->unsigned()->nullable();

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
        Schema::dropIfExists('mst_ter_pph21');
    }
}