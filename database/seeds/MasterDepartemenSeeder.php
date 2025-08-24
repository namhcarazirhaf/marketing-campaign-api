<?php

namespace Database\Seeds;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Crypt;

class MasterDepartemenSeeder extends Seeder
{
    public function run()
    {
        DB::table('mst_departemen')->insert([
            'departemen_code' => 'MD001',
            'departemen_name' => 'IT',
            'customer_code' => 'MC001',
            'created_by' => 1,
            'created_at' => '2025-01-01 00:00:00'
        ]);
    }
}