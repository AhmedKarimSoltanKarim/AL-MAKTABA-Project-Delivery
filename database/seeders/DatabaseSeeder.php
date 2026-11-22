<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            User::factory()->admin()->create([
                'name' => 'Ahmed Karim',
                'email' => 'admin@almaktaba.test',
            ]);

            User::factory()->librarian()->create([
                'name' => 'Layla Haddad',
                'email' => 'librarian@almaktaba.test',
            ]);

            User::factory()->member()->create([
                'name' => 'Omar Farouk',
                'email' => 'member@almaktaba.test',
                'membership_number' => 'MBR-00-000001',
            ]);

            User::factory()->member()->count(12)->create();
        });
    }

}
