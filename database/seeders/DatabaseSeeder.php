<?php

namespace Database\Seeders;

use App\Modules\Access\Database\Seeders\AccessSeeder;
use App\Modules\Settings\Database\Seeders\SettingsSeeder;
use App\Modules\Users\Database\Seeders\AdminUserSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            AccessSeeder::class,
            SettingsSeeder::class,
            AdminUserSeeder::class,
            NarayanaContentSeeder::class,
        ]);
    }
}
