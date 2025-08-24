<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddTunjanganKhususJabatanGajiPokokTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('gaji_pokok', function (Blueprint $table) {
            $table->decimal('tunjangan_khusus', 15)->nullable();
            $table->decimal('tunjangan_jabatan', 15)->nullable();
            $table->decimal('tunjangan_tetap', 15)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('gaji_pokok', function (Blueprint $table) {
            $table->dropColumn('tunjangan_khusus');
            $table->dropColumn('tunjangan_jabatan');
            $table->dropColumn('tunjangan_tetap');
        });
    }
}

