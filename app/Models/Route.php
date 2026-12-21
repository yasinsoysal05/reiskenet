<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Session;

use App\Traits\AdminSlugTrait;

class Route extends Model
{
    use HasFactory;
    use SoftDeletes;
    use AdminSlugTrait;

    public function path() 
    {
        return $this->belongsTo(Path::class, 'slug_id' , 'path_type_id')->where('language_code',$this->lang);
    }

    public static function getSlugs($slug, $slugNum) 
    {
        $steps = array();

        $slugs[] = $slug;
        if ($slugNum) {
            $slugs = array_merge($slugs, explode("/", $slugNum));
        }

        return $slugs;
    }

    public static function getSlugComponents($slugs) 
    {
        $step = Route::getStep($slugs);
        $steps = Route::getSteps($slugs);
        $page = Route::getPage($steps[0]['step_1']);

        if($step == 1) {
            $category = '';
            $subCategory = '';
            $ingredient = '';
        } else if($step == 2) {
            $category = Route::getCategory($steps[1]['step_2']);
            if($category) {
                $subCategory = '';
                $ingredient = '';
            } else {
                $ingredient = Route::getIngredient($page, $steps[1]['step_2']);
                if($ingredient) {
                    $category = '';
                    $subCategory = '';
                } else {
                    abort(404);
                }
            }
        } else if($step == 3) {
            $category = Route::getCategory($steps[1]['step_2']);
            if($category) {
                $subCategory = Route::getCategory($steps[2]['step_3'], $category);
                if($subCategory) {
                    $ingredient = '';
                } else {
                    $ingredient = Route::getIngredient($page, $steps[2]['step_3']);
                    if($ingredient) {
                        $subCategory = '';
                    } else {
                        abort(404);
                    }
                }
            } else {
                abort(404);
            }
        } else if($step == 4) {
            $category = Route::getCategory($steps[1]['step_2']);
            if($category) {
                $subCategory = Route::getCategory($steps[2]['step_3'], $category);
                if($subCategory) {
                    $ingredient = Route::getIngredient($page, $steps[3]['step_4']);  
                    if(!$ingredient) {
                        abort(404);
                    }
                } else {
                    abort(404);
                }
            } else {
                abort(404);
            }
        } else if($step > 4) {
            abort(404);
        }

        return array('step' => $step, 'page' => $page, 'category' => $category, 'sub_category' => $subCategory, 'ingredient' => $ingredient);
    }

    public static function getLangAtach($slugs) 
    {
        $lang = Language::where('language_code',$slugs[0])->first();
        if($lang) {
            return true;
        } else {
            return false;
        } 
    }

    public static function getStep($slugs)
    {
        $langAtach = Route::getLangAtach($slugs);

        if($langAtach == false) {
            return count($slugs);
        } else {
            return count($slugs) - 1;
        }
    }

    public static function getSteps($slugs)
    {
        $langAtach = Route::getLangAtach($slugs);

        if($langAtach == false) {
            $steps = collect();
            foreach($slugs as $key => $slug) {
                $steps->push(['step_'.($key + 1) => $slug]);
            }

        } else {
            $steps = collect();
            foreach($slugs as $key => $slug) {
                if($key != 0) {
                    $steps->push(['step_'.$key => $slug]);
                }
            }
        }

        return $steps;
    }

    public static function getPage($pageUrl) 
    {
        $pageRoute = Route::where('url', $pageUrl)->where('lang',Session::get('appLocale'))->firstOrFail();
        $page = Page::where('status','active')->where('route_id', $pageRoute->id)->firstOrFail();

        return $page;
    }

    public static function getCategory($categoryUrl, $parent = null)
    {
        $locale = Session::get('appLocale');
        $categoryPathTypeIds = Path::where('language_code', $locale)
            ->whereIn('type', [
                'category',
                'product_category',
                'post_category',
                'work_category',
            ])
            ->pluck('path_type_id');
        if ($categoryPathTypeIds->isEmpty()) {
            return '';
        }
        $route = Route::where('url', $categoryUrl)
            ->whereIn('slug_id', $categoryPathTypeIds)
            ->where('lang', $locale)
            ->first();
        if($route) {
            if($parent) {
                $category = Category::where('status','active')->where('parent_id',$parent->id)->where('route_id',$route->id)->first();
            } else {
                $category = Category::with(['childs' => function ($query) {
                    $query->where('status', 'active')->orderBy('order');
                }])->where('status','active')->where('route_id',$route->id)->first();
            }
        } else {
            $category = '';
        }

        return $category;
    }

    public static function getIngredient($page, $ingredientUrl)
    {
        $locale = Session::get('appLocale');
        $path = Path::where('type', $page->type)->where('language_code', $locale)->firstOrFail();
        $route = Route::where('url', $ingredientUrl)
            ->where('slug_id', $path->path_type_id)
            ->where('lang', $locale)
            ->first();
        if($route) {
            $modal = 'App\Models'.'\\'.ucfirst($page->type);
            $ingredient = $modal::where('status','active')->where('route_id', $route->id)->first();
        } else {
            $ingredient = '';
        }

        return $ingredient; 
    }

    public function slug_path() 
    {
        return $this->belongsTo(Path::class, 'slug_id', 'path_type_id')->where('language_code', $this->lang);
    }
}
