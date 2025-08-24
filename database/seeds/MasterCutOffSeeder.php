<?php

namespace Database\Seeds;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Crypt;

class MasterCutOffSeeder extends Seeder
{
    public function run()
    {
        DB::table('mst_roles')->insert([
            'customer_code' => 'MC001',
            'cutoff_start' => 16,
            'cutoff_end' => 15,
            'created_by' => 1,
            'created_at' => '2025-01-01 00:00:00'
        ]);
    }
}