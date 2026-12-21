<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'option_name',
        'option_value',
    ];

    /** @var array<string, string|null>|null İstek içi ayar hafızası. */
    protected static ?array $optionMemo = null;

    /**
     * Ayarlar istek boyunca değişmez ve tablo küçüktür (17 satır); her çağrıda
     * ayrı sorgu atmak yerine tamamını bir kez okuyup saklıyoruz. Vitrin
     * sayfalarında bu metot istek başına 8 kez çağrılıyordu.
     */
    public static function option(string $name, $default = null)
    {
        if (static::$optionMemo === null) {
            static::$optionMemo = static::query()
                ->pluck('option_value', 'option_name')
                ->all();
        }

        $value = static::$optionMemo[$name] ?? null;

        return ($value !== null && $value !== '') ? $value : $default;
    }

    public static function getAllSettings()
    {
        $settings = Setting::get();
        $res = null;

        foreach ($settings as $setting) {
            switch ($setting->option_name) {
                case 'site_name':
                    $res['site_name'] = $setting->option_value;
                    break;
                
                case 'site_tagline':
                    $res['site_tagline'] = $setting->option_value;
                    break;

                case 'site_desc':
                    $res['site_desc'] = $setting->option_value;
                    break;

                case 'site_address':
                    $res['site_address'] = $setting->option_value;
                    break;

                case 'site_phone':
                    $res['site_phone'] = $setting->option_value;
                    break;

                case 'site_fax':
                    $res['site_fax'] = $setting->option_value;
                    break;

                case 'site_email':
                    $res['site_email'] = $setting->option_value;
                    break;

                case 'map':
                    $res['map'] = $setting->option_value;
                    break;

                case 'site_indexing':
                    if($setting->option_value == "false") {
                        $res['site_indexing'] = "<meta name='robots' content='noindex, nofollow'>";
                    }
                    break;

                case 'site_js':
                    $res['site_js'] = "<script>" . $setting->option_value . "</script>";
                    break;

                case 'site_css':
                    $res['site_css'] = "<style>" . $setting->option_value . "</style>";
                    break;

                case 'sitemap':
                    $res['sitemap'] = $setting->option_value;
                    break;

                case 'site_gtag':
                    if($setting->option_value) {
                        $res['site_gtag'] = "<script async src='https://www.googletagmanager.com/gtag/js?id=" . $setting->option_value . "'></script>

                        <script>
                            window.dataLayer = window.dataLayer || [];
                            function gtag(){dataLayer.push(arguments);}
                            gtag('js', new Date());

                            gtag('config', '" . $setting->option_value . "');
                        </script>";
                    }
                    break;

                case 'site_default_meta_title':
                    $res['site_default_meta_title'] = $setting->option_value;
                    break;

                case 'site_default_meta_description':
                    $res['site_default_meta_description'] = $setting->option_value;
                    break;

                case 'site_default_meta_keywords':
                    $res['site_default_meta_keywords'] = $setting->option_value;
                    break;

                case 'site_default_meta_image':
                    $res['site_default_meta_image'] = $setting->option_value;
                    break;
                    
                default:
                    # code...
                    break;
            }
        }

        return ($res);
    }
}
