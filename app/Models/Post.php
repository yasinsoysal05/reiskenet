<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Session;
use App\Traits\VersionTrait;

class Post extends Model
{
  use HasFactory;
  use SoftDeletes;
  use VersionTrait;

  public $multiVariable = 'posts';
  public $singleVariable = 'post';

  protected $casts = [
    'blocks' => 'array',
    'published_at' => 'datetime',
  ];

  public function user()
  {
    return $this->belongsTo(User::class);
  }

  public function category()
  {
    return $this->belongsTo(Category::class);
  }

  public function meta()
  {
    return $this->belongsTo(Meta::class);
  }

  public function postslug()
  {
    return $this->belongsTo(Postslug::class);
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
    $label = $this->getTypePathLabel();
    $link = '';

    if ($this->category) {
      # code...
      $parents = $this->category->getParentsAttribute();
      if ($this->language_code == $baseLang->language_code) {
        $link = \App\Support\Locales::prefix($this->language_code) . '/' . $label . $link  . '/' .  $this->category->categoryslug->url;
      } else {
        $link = $label . $link  . '/' .  $this->category->categoryslug->url;
      }
      foreach ($parents as $key => $parent) {
        # code...
        $link = $link . '/' . $parent->categoryslug->url;
      }
    } else {
      if ($this->language_code == $baseLang->language_code) {
        $link = $label;
      } else {
        $link = \App\Support\Locales::prefix($this->language_code) . '/' . $label;
      }
    }

    return $link;
  }

  public function link($type = null)
  {
    $baseLang = Language::getBaseLanguage();
    $label = $this->getTypePathLabel();
    $link = '';

    if ($this->category) {
      # code...
      $parents = $this->category->getParentsAttribute();
      foreach ($parents as $key => $parent) {
        # code...
        $link = $parent->categoryslug->url . '/' . $link;
      }
      if ($this->language_code == $baseLang->language_code) {
        $link = $label . $link  . '/' .  $this->category->categoryslug->url . '/' . $this->postslug->url;
      } else {
        $link = \App\Support\Locales::prefix($this->language_code) . '/' . $label . $link  . '/' .  $this->category->categoryslug->url . '/' . $this->postslug->url;
      }
    } else {
      if ($this->language_code == $baseLang->language_code) {
        $link = $label  . '/' . $this->postslug->url;
      } else {
        $link = \App\Support\Locales::prefix($this->language_code) . '/' . $label  . '/' . $this->postslug->url;
      }
    }

    return $link;
  }

  public function getTypePathLabel()
  {
    $path = Path::lookup($this->type, $this->language_code);
    if ($path) {
      return $path->label;
    } else {
      return '';
    }
  }


  public function description($limit = 60)
  {
    $content = $this->content;

    // Eğer content boşsa blocks alanından içerik al
    if (empty($content) || trim($content) === '') {
      $content = $this->getContentFromBlocks();
    }

    // İlk paragrafı bul
    $startPosition = strpos($content, '<p>');
    if ($startPosition !== false) {
      $content = substr($content, $startPosition);
    }

    // İçeriğin limitli halini al
    $limitedContent = Str::limit($content, $limit);

    // <a> etiketlerini çıkar
    $limitedContentWithoutLinks = strip_tags($limitedContent, '<p><br>'); // Sadece <p> ve <br> etiketlerini koru

    return $limitedContentWithoutLinks;
  }

  /**
   * Blocks alanından metin içeriğini çıkarır
   */
  public function getContentFromBlocks()
  {
    if (empty($this->blocks)) {
      return '';
    }

    $blocks = is_string($this->blocks) ? json_decode($this->blocks, true) : $this->blocks;
    
    if (!is_array($blocks)) {
      return '';
    }

    $content = '';
    
    foreach ($blocks as $block) {
      if (!isset($block['type'])) {
        continue;
      }

      // Text bloğundan içerik al
      if ($block['type'] === 'text' && isset($block['content'])) {
        $content .= $block['content'] . ' ';
      }
      
      // Diğer blok tiplerinden de metin içeriği çıkarmaya çalış
      if (isset($block['content']) && is_string($block['content'])) {
        $content .= $block['content'] . ' ';
      }
      
      // Items içeren bloklar için
      if (isset($block['items']) && is_array($block['items'])) {
        foreach ($block['items'] as $item) {
          if (isset($item['content']) && is_string($item['content'])) {
            $content .= $item['content'] . ' ';
          }
          if (isset($item['title']) && is_string($item['title'])) {
            $content .= $item['title'] . ' ';
          }
          if (isset($item['description']) && is_string($item['description'])) {
            $content .= $item['description'] . ' ';
          }
        }
      }
    }

    return trim($content);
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
    return $this->hasMany(Tab::class, 'item_id', 'id')->where('type', 'post');
  }

  /** Yazı gövdesinin HTML'i (blok editöründeki metin bölümleri sırayla). */
  public function bodyHtml(): string
  {
    $html = '';
    foreach ((array) ($this->blocks ?? []) as $block) {
      if (! is_array($block) || ! empty($block['hidden'])) {
        continue;
      }
      $d = (array) ($block['data'] ?? []);
      if (($block['type'] ?? '') === 'rich-text') {
        $html .= (! empty($d['title']) ? '<h2>'.e($d['title']).'</h2>' : '').($d['content'] ?? '');
      } elseif (($block['type'] ?? '') === 'html') {
        $html .= $d['html'] ?? '';
      }
    }

    return $html !== '' ? $html : (string) $this->content;
  }

  /** Kart görseli (kapak), yoksa banner. */
  public function coverUrl(): string
  {
    return \App\Support\Site::media($this->cover_image_id ?: $this->banner_image_id);
  }

  /** Yazı sayfasının üst görseli (banner), yoksa kapak. */
  public function heroUrl(): string
  {
    return \App\Support\Site::media($this->banner_image_id ?: $this->cover_image_id);
  }

  public function url(): string
  {
    return '/'.ltrim((string) $this->link(), '/');
  }

  /** Okuma süresi (dakika). */
  public function readingMinutes(): int
  {
    return \App\Support\Blog::minutes($this->bodyHtml());
  }

  /** Blog listesindeki yazılar (yayında + "listede göster" açık), sıraya ve tarihe göre. */
  /** Blog listesinde görünen yazılar. */
  public function scopePublished($query, ?string $lang = null)
  {
    return $query->live($lang)->where('show_in_list', true);
  }

  /** Bulunduğu dilde yazılmış yazılar ("Yazının dili" boş ya da kaydın diliyle aynı). */
  public function scopeInOwnLanguage($query)
  {
    return $query->where(fn ($q) => $q->whereNull('body_lang')->orWhere('body_lang', '')->orWhereColumn('body_lang', 'language_code'));
  }

  /** Başka bir dilde yazılmış yazılar (örn. Türkçe blogdaki Fransızca yazı). */
  public function scopeInOtherLanguage($query)
  {
    return $query->where('body_lang', '!=', '')->whereColumn('body_lang', '!=', 'language_code');
  }

  /** Yazı başka bir dilde yazılmışsa o dilin kodu, değilse null. */
  public function otherLanguage(): ?string
  {
    $code = trim((string) $this->body_lang);

    return $code !== '' && $code !== $this->language_code ? $code : null;
  }

  /** Yayındaki tüm yazılar (listede gizlenenler dahil), liste sırasıyla. */
  public function scopeLive($query, ?string $lang = null)
  {
    return $query->where('type', \App\Support\PostKind::NEWS)->where('status', 'active')
      ->where('language_code', $lang ?? \App\Support\Locales::current())
      ->orderBy('order')->orderByDesc('created_at')->orderByDesc('id');
  }
}
