<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Sosyal medya hesapları (Ayarlar › Sosyal Medya). Adresi boş olan ikon sitede gösterilmez. */
class SocialMediasTableSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();
        DB::table('social_medias')->delete(); // truncate MySQL'de işlemi bitirir (testlerde veri sızar)
        DB::table('social_medias')->insert([
            ['option_name' => 'facebook', 'option_value' => 'https://www.facebook.com/reis.standing.seam.technologies', 'icon' => 'fab fa-facebook', 'created_at' => $now],
            ['option_name' => 'youtube', 'option_value' => 'https://www.youtube.com/@reis-standing-seam', 'icon' => 'fab fa-youtube', 'created_at' => $now],
            ['option_name' => 'instagram', 'option_value' => 'https://www.instagram.com/reis_standing_seam/', 'icon' => 'fab fa-instagram', 'created_at' => $now],
            ['option_name' => 'tiktok', 'option_value' => 'https://www.tiktok.com/@reis.standing.sea', 'icon' => 'fab fa-tiktok', 'created_at' => $now],
            ['option_name' => 'linkedin', 'option_value' => '', 'icon' => 'fab fa-linkedin-in', 'created_at' => $now],
            ['option_name' => 'x', 'option_value' => '', 'icon' => 'fab fa-x-twitter', 'created_at' => $now],
        ]);
    }
}
