<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddNoBpjsNoNpwpMariageStatusProfilesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->string('no_bpjsk')->nullable();
            $table->string('no_npwp')->nullable();
            $table->string('mariage_status')->nullable();
            $table->date('joindate')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->dropColumn('no_bpjsk');
            $table->dropColumn('no_npwp');
            $table->dropColumn('mariage_status');
            $table->dropColumn('joindate');
        });
    }
}

