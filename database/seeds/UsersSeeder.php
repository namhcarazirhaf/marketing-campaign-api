<?php

namespace Database\Seeds;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Crypt;

class UserSeeder extends Seeder
{
    public function run()
    {
        DB::table('users')->insert([
            'users_id' => 1,
            'nik' => 'KBP-12345',
            'password' => 'eyJpdiI6InpiRUUyQXZJdmZNYStOZWd5cjNobVE9PSIsInZhbHVlIjoiaVpQMGdzWnBiWHROV2xEanBtMkJrUT09IiwibWFjIjoiZmViY2E5ZmMxMmMwN2E2ZTY1MjBmNzRjODJhODEzMmE5Y2M0ZGE5MzI5MjcxMDE0NTY1ZWY4NWE0OWI1ZTNiNCJ9', // password = 123
            'identity_number' => null,
            'profile_name' => 'FAHRIZA',
            'profile_gender' => 'LAKI-LAKI',
            'profile_address' => 'JAKARTA TIMUR',
            'profile_phone' => '0842738123',
            'profile_phone2' => '',
            'birthplace' => null,
            'birthdate' => null,
            'created_by' => 1,
            'remaining_leave' => 12,
        ]);
    }
}