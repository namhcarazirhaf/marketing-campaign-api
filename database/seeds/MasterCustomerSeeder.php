<?php

namespace Database\Seeds;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Crypt;

class MasterCustomerSeeder extends Seeder
{
    public function run()
    {
        DB::table('mst_customer')->insert([
            'customer_code' => 'MC001',
            'customer_name' => 'PT. KREASI BOGA PRIMATAMA',
            'customer_address' => 'JAKARTA TIMUR',
            'customer_pos_code' => '17124',
            'customer_latitude' => '1234111',
            'customer_longitude' => '1241241',
            'status'    => 1,
            'prefix'    => 'KBP',
            'created_by' => 1,
        ]);
    }
}