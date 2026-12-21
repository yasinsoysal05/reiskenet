<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SocialMedia extends Model
{
    use HasFactory;

    protected $table = 'social_medias';

    public static function getAllSocialMedias()
    {
        $socialMedias = SocialMedia::get();
        $res = null;

        foreach($socialMedias as $socialMedia) {
            switch ($socialMedia->option_name) {
                case 'facebook':
                    $res['facebook'] = $socialMedia->option_value;
                    break;

                case 'twitter':
                    $res['twitter'] = $socialMedia->option_value;
                    break;

                case 'instagram':
                    $res['instagram'] = $socialMedia->option_value;
                    break;

                case 'youtube':
                    $res['youtube'] = $socialMedia->option_value;
                    break;

                case 'linkedin':
                    $res['linkedin'] = $socialMedia->option_value;
                    break;

                case 'tiktok':
                    $res['tiktok'] = $socialMedia->option_value;
                    break;

                case 'pinterest':
                    $res['pinterest'] = $socialMedia->option_value;
                    break;
                
                default:
                    # code...
                    break;
            }
        }

        return ($res);
    }
}
