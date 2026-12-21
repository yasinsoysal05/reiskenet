<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Meta extends Model
{
    use HasFactory;
    use SoftDeletes;
    public $singleVariable = 'meta';

    public static function getMeta($item) 
    {
        $meta = Meta::where('id', $item->meta_id)->first();
        $globalTitle = Meta::getGlobalTitle();
        $itemTitle = data_get($item, 'title');
        $itemContent = data_get($item, 'content', '');
        $defaultDescription = Setting::option('site_default_meta_description', Setting::option('site_desc', ''));
        $defaultKeywords = Setting::option('site_default_meta_keywords', '');

        if(empty($meta)) {
            $meta = new Meta;
            $meta->title = $itemTitle ? ($itemTitle . ' | ' . $globalTitle) : $globalTitle;
            $meta->description = !empty($itemContent) ? Meta::sanitize($itemContent) : $defaultDescription;
            $meta->keywords = $defaultKeywords;
        } else {
            if(empty($meta->title)) {
                $meta->title = $itemTitle ? ($itemTitle . ' | ' . $globalTitle) : $globalTitle;
            }
            if(empty($meta->description)) {
                $meta->description = !empty($itemContent) ? Meta::sanitize($itemContent) : $defaultDescription;
            }
            if (empty($meta->keywords)) {
                $meta->keywords = $defaultKeywords;
            }
        }

        return $meta;
    }

    public static function getGlobalTitle() 
    {
        $siteName = Setting::where('option_name', 'site_name')->first();
        //$siteTag = Setting::where('option_name', 'site_tagline')->first();
        if ($siteName && $siteName->option_value) {
            $globalTitle = $siteName->option_value;
        } else {
            $globalTitle = config('app.name');
        }

        return $globalTitle;
    }

    public static function sanitize($content) 
    {    
        $content = trim(preg_replace('/\s\s+/', ' ', strip_tags(html_entity_decode($content))));
        return (new self)->strLimit($content , 152);
    }

    public function strLimit($content , $limit) 
    {
        return Str::limit($content, $limit);
    }
}
