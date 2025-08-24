<?php

namespace Database\Seeds;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Crypt;

class PlacementDepartemenSeeder extends Seeder
{
    public function run()
    {
        DB::table('placement_departemen')->insert([
            'users_id' => 1,
            'departemen_code' => 'MD001',
            'created_by' => 1,
            'created_at' => '2025-01-01 00:00:00'
        ]);
    }
}