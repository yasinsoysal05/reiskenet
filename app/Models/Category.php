<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Session;
use Illuminate\Database\Eloquent\Collection;
use App\Traits\VersionTrait;

class Category extends Model
{
  use HasFactory;
  use SoftDeletes;
  use VersionTrait;
  public $multiVariable = 'categories';
  public $singleVariable = 'category';

  protected $casts = [
    'blocks' => 'array',
  ];

  public static function types()
  {
    $types = collect([
      ['type' => 'post_category', 'title' => 'Post Category'],
    ]);

    return $types;
  }

  public function user()
  {
    return $this->belongsTo(User::class);
  }

  public function meta()
  {
    return $this->belongsTo(Meta::class);
  }

  public function categoryslug()
  {
    return $this->belongsTo(Categoryslug::class);
  }

  public function parent()
  {
    return $this->belongsTo(Category::class, 'parent_id');
  }

  public function childs()
  {
    return $this->hasMany(Category::class, 'parent_id')->orderBy('order', 'asc');
  }

  /**
   * Alias for {@see childs()} (used by tree helpers and older templates).
   */
  public function children()
  {
    return $this->childs();
  }

  public function getParentsAttribute()
  {
    $parents = collect([]);

    $parent = $this->parent;

    while (!is_null($parent)) {
      $parents->push($parent);
      $parent = $parent->parent;
    }

    return $parents;
  }

  /**
   * Slug'ı eksik / sarkan referanslı kategorileri atlar.
   * Tek bozuk kayıt yüzünden tüm liste sayfasının 500 vermesini önler.
   */
  protected function parentSlugPath(): string
  {
    $link = '';

    // getParentsAttribute en yakın üstten başlar; adres en üstten aşağı doğru yazılır.
    foreach ($this->getParentsAttribute()->reverse() as $parent) {
      $url = $parent->categoryslug?->url;
      if ($url) {
        $link = $link.'/'.$url;
      }
    }

    return $link;
  }

  public function rear($type = null)
  {
    $languageCode = $this->language_code;
    $baseLang = Language::getBaseLanguage();
    $label = $this->getTypePathLabel();
    $link = $this->parentSlugPath();

    if ($languageCode === $baseLang->language_code) {
      $link = $label.$link;
    } else {
      $link = \App\Support\Locales::prefix($languageCode).'/'.$label.$link;
    }

    return $link;
  }

  public function link($type = null)
  {
    $languageCode = $this->language_code;
    $baseLang = Language::getBaseLanguage();
    $label = $this->getTypePathLabel();
    $link = $this->parentSlugPath();

    $ownSlug = $this->categoryslug?->url;
    if ($ownSlug) {
      $link = $link.'/'.$ownSlug;
    }

    if ($languageCode === $baseLang->language_code) {
      $link = $label.$link;
    } else {
      $link = \App\Support\Locales::prefix($languageCode).'/'.$label.$link;
    }

    return $link;
  }

  public function getTypePathLabel()
  {
    $path = Path::lookup($this->type, $this->language_code);
    if ($path) {
      return $path->label;
    } else {
    }
    return '';
  }

  public function cover()
  {
    return Media::getImageUrl($this->cover_image_id);
  }

  public function detailImage()
  {
    return Media::getImageUrl($this->detail_image_id);
  }

  public function banner()
  {
    return Media::getImageUrl($this->banner_image_id);
  }

  public function tabs()
  {
    return $this->hasMany(Tab::class, 'item_id', 'id')->where('type', 'category');
  }

  public function versions()
  {
    return $this->hasMany(CategoryVersion::class);
  }

  public function latestVersion()
  {
    return $this->hasOne(CategoryVersion::class)->latest();
  }
}
