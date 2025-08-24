<?php

namespace Database\Seeds;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Crypt;

class UserRolesSeeder extends Seeder
{
    public function run()
    {
        DB::table('user_roles')->insert([
            'users_id' => 1,
            'mst_roles_id' => 1,
            'created_by' => 1,
            'created_at' => '2025-01-01 00:00:00'
        ]);
    }
}