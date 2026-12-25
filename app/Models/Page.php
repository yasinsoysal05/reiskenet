<?php

namespace App\Models;

use Illuminate\Support\Facades\Session;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Traits\VersionTrait;

class Page extends Model
{
  use HasFactory;
  use SoftDeletes;
  use VersionTrait;

  public $timestamps = true;
  protected $dates = ['deleted_at'];
  private static $type = 'page';
  public $multiVariable = 'pages';
  public $singleVariable = 'page';

  protected $casts = [
    'blocks' => 'array',
  ];

  public function pageslug()
  {
    return $this->belongsTo(Pageslug::class, 'pageslug_id');
  }

  public function parent()
  {
    return $this->belongsTo(Page::class, 'parent_id');
  }

  public function childs()
  {
    return $this->hasMany(Page::class, 'parent_id')->orderBy('order', 'asc');
  }


  /** Kenar menüde ve gezintide görünen ad: tanımlıysa `menu_title`, değilse sayfa başlığı. */
  public function menuLabel(): string
  {
    $label = trim((string) $this->menu_title);

    return $label !== '' ? $label : (string) $this->title;
  }

  /** Başlık bölümü dışında gösterilecek içerik yok mu? (içeriği henüz girilmemiş iskelet sayfalar) */
  public function hasNoContent(): bool
  {
    if (in_array($this->type, ['home', 'not_found'], true)) { // 404 sayfası yalnızca başlık bölümünden oluşur
      return false;
    }
    foreach ((array) $this->blocks as $block) {
      $type = $block['type'] ?? '';
      if ($type === 'page-header' || ! empty($block['hidden'])) {
        continue;
      }
      if ($type === 'rich-text') {
        $d = (array) ($block['data'] ?? []);
        if (trim((string) ($d['title'] ?? '')) === '' && trim(strip_tags((string) ($d['content'] ?? ''), '<img><video><iframe><table>')) === '') {
          continue;
        }
      }

      return false;
    }

    return true;
  }

  public function meta()
  {
    return $this->belongsTo(Meta::class);
  }

  public function user()
  {
    return $this->belongsTo(User::class);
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

  public function rear()
  {
    $baseLang = Language::getBaseLanguage();
    $link = '';
    if ($this->parent) {
      $parents = $this->getParentsAttribute();
      foreach ($parents as $key => $parent) {
        # code...
        $link = $parent->pageslug->url . '/' . $link;
      }
    }

    if ($this->language_code == $baseLang->language_code) {
      $link =  $link;
    } else {
      $link = \App\Support\Locales::prefix($this->language_code) . '/' . $link;
    }


    return $link;
  }


  public function link()
  {
    $baseLang = Language::getBaseLanguage();
    $link = '';
    if ($this->parent) {
      $parents = $this->getParentsAttribute();
      foreach ($parents as $key => $parent) {
        # code...
        $link = $parent->pageslug->url . '/' . $link;
      }
    }
    if ($this->language_code == $baseLang->language_code) {
      $link =  $link . $this->pageslug->url;
    } else {

      $link = \App\Support\Locales::prefix($this->language_code) . '/' . $link . $this->pageslug->url;
    }
    return $link;
  }

  public function getTypePathLabel()
  {
    $path = Path::where('type', $this->type)->where('language_code', $this->language_code)->first();
    if ($path) {
      return $path->label;
    } else {
      return '';
    }
  }

  public function getTypePathType()
  {
    $path = Path::lookup($this->type, $this->language_code);
    if ($path) {
      return $path->type;
    } else {
      return '';
    }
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
    return $this->hasMany(Tab::class, 'item_id', 'id')->where('type', 'page')->orderBy('order', 'asc');
  }
}
