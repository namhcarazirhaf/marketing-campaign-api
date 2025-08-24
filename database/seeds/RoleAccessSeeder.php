<?php

namespace Database\Seeds;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Crypt;

class RoleAccessSeeder extends Seeder
{
    public function run()
    {
        DB::table('role_access')->insert([
            'mst_roles_id' => 1,
            'menu_access' => null,
            'submenu_access' => null,
            'created_by' => 1,
            'updated_by' => null,
            'deleted_by' => null,
            "created_at" => Carbon::now(),
            "updated_at" => Carbon::now(),
            'deleted_at' => null,
        ]);
        DB::table('role_access')->insert([
            'mst_roles_id' => 2,
            'menu_access' => '1,2,3,4,5,6,7,8,9,10,11,12,13,14,15,16,17,18,19,20,21,22,23,24',
            'submenu_access' => '1,2,3,4,5,6,7,8,9,10,11,12,13,14,15,16,17,18,19,20,21,22',
            'created_by' => 1,
            'updated_by' => null,
            'deleted_by' => null,
            "created_at" => Carbon::now(),
            "updated_at" => Carbon::now(),
            'deleted_at' => null,
        ]);

        DB::table('role_access')->insert([
            'mst_roles_id' => 3,
            'menu_access' => '1,22,23,20,21,24',
            'submenu_access' => '21,20',
            'created_by' => 1,
            'updated_by' => null,
            'deleted_by' => null,
            "created_at" => Carbon::now(),
            "updated_at" => Carbon::now(),
            'deleted_at' => null,
        ]);
        DB::table('role_access')->insert([
            'mst_roles_id' => 4,
            'menu_access' => '1,2,4,5,6,7,12,13,16,17,24,8',
            'submenu_access' => '1,2,3,4,7,8,9,10,11,12,18,22',
            'created_by' => 1,
            'updated_by' => 1,
            'deleted_by' => null,
            "created_at" => Carbon::now(),
            "updated_at" => Carbon::now(),
            'deleted_at' => null,
        ]);
    }
}
