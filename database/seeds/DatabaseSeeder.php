<?php

namespace Database\Seeds;

use App\Models\Settings\Submenu;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // $this->call('UsersTableSeeder');
        $this->call(UserSeeder::class);
        $this->call(MasterCustomerSeeder::class);
        $this->call(MasterDepartemenSeeder::class);
        $this->call(MasterCutOffSeeder::class);
        $this->call(MasterRolesSeeder::class);
        $this->call(RoleAccessSeeder::class);
        $this->call(MenuSeeder::class);
        $this->call(SubmenuSeeder::class);
        $this->call(PlacementSeeder::class);
        $this->call(PlacementDepartemenSeeder::class);
        $this->call(UserRolesSeeder::class);
    }
}
