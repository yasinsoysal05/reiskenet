<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Yeni kurulum: php artisan migrate:fresh --seed
     */
    public function run(): void
    {
        $this->call([
            UsersTableSeeder::class,
            LanguagesTableSeeder::class,
            PathsTableSeeder::class,
            SettingsTableSeeder::class,
            ModulesTableSeeder::class,
            SocialMediasTableSeeder::class,
            ReisSeeder::class,
        ]);
    }
}
