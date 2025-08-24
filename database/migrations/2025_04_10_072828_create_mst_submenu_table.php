<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateMstSubmenuTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('mst_submenu', function (Blueprint $table) {
            $table->increments('id');
            $table->string('menu_code')->nullable();
            $table->string('submenu_name')->nullable();
            $table->string('submenu_component')->nullable();
            $table->integer('submenu_status')->default(1);
            $table->integer('submenu_urutan')->default(0);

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
        Schema::dropIfExists('mst_submenu');
    }
}
