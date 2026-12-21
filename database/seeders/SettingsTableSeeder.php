<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SettingsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::table('settings')->delete(); // truncate MySQL'de işlemi bitirir (testlerde veri sızar)

        DB::table('settings')->insert([
            'option_name' => 'site_name',
            'option_value' => '',
            'created_at' => Carbon::now()
        ]);

        DB::table('settings')->insert([
            'option_name' => 'site_tagline',
            'option_value' => '',
            'created_at' => Carbon::now()
        ]);

        DB::table('settings')->insert([
            'option_name' => 'site_desc',
            'option_value' => '',
            'created_at' => Carbon::now()
        ]);

        DB::table('settings')->insert([
            'option_name' => 'site_email',
            'option_value' => '',
            'created_at' => Carbon::now()
        ]);

        DB::table('settings')->insert([
            'option_name' => 'site_logo',
            'option_value' => '',
            'created_at' => Carbon::now()
        ]);

        DB::table('settings')->insert([
            'option_name' => 'site_address',
            'option_value' => '',
            'created_at' => Carbon::now()
        ]);

        DB::table('settings')->insert([
            'option_name' => 'site_lang',
            'option_value' => '',
            'created_at' => Carbon::now()
        ]);

        DB::table('settings')->insert([
            'option_name' => 'map',
            'option_value' => '',
            'created_at' => Carbon::now()
        ]);

        DB::table('settings')->insert([
            'option_name' => 'site_phone',
            'option_value' => '',
            'created_at' => Carbon::now()
        ]);

        DB::table('settings')->insert([
            'option_name' => 'site_fax',
            'option_value' => '',
            'created_at' => Carbon::now()
        ]);

        DB::table('settings')->insert([
            'option_name' => 'site_indexing',
            'option_value' => '',
            'created_at' => Carbon::now()
        ]);

        DB::table('settings')->insert([
            'option_name' => 'site_gtag',
            'option_value' => '',
            'created_at' => Carbon::now()
        ]);

        DB::table('settings')->insert([
            'option_name' => 'import_javascript',
            'option_value' => '',
            'created_at' => Carbon::now()
        ]);

        DB::table('settings')->insert([
            'option_name' => 'import_css',
            'option_value' => '',
            'created_at' => Carbon::now()
        ]);

        DB::table('settings')->insert([
            'option_name' => 'sitemap',
            'option_value' => 'false',
            'created_at' => Carbon::now()
        ]);

        DB::table('settings')->insert([
            'option_name' => 'live',
            'option_value' => 'false',
            'created_at' => Carbon::now()
        ]);

        DB::table('settings')->insert([
            'option_name' => 'domain',
            'option_value' => 'reiskenet.com.tr',
            'created_at' => Carbon::now()
        ]);
    }
}
