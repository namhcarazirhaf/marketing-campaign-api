<?php

namespace Database\Seeds;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Crypt;

class MasterRolesSeeder extends Seeder
{
    public function run()
    {
        DB::table('mst_roles')->insert([
            'role_code' => 'MRA001',
            'role_name' => 'USER',
            'role_description' => 'USER MOBILE ACCESS',
            'created_by' => 1,
            'created_at' => '2025-01-01 00:00:00'
        ]);

        DB::table('mst_roles')->insert([
            'role_code' => 'MRA002',
            'role_name' => 'ADMINSITRATOR',
            'role_description' => 'ADMINISTRATOR ACCESS',
            'created_by' => 1,
            'created_at' => '2025-01-01 00:00:00'
        ]);
    }
}