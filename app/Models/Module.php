<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Module extends Model
{
  use HasFactory;

  /**
   * The table associated with the model.
   *
   * @var string
   */
  protected $table = 'modules';

  /**
   * Indicates if the model should be timestamped.
   *
   * @var bool
   */

  public $timestamps = false;

  public static function getModel($type)
  {
    if ($type == 'page') {
      return new Page;
    } else if ($type == 'post_category') {
      return new Category;
    } else if ($type == 'category') {
      return new Category;
    } else if ($type == 'post') {
      return new Post;
    } else if ($type == 'media') {
      return new Media;
    } else if ($type == 'user') {
      return new User;
    } else if ($type == 'tab') {
      return new Tab;
    } else if ($type == 'product') {
      return new \App\Models\Product;
    } else if ($type == 'product_category') {
      return new \App\Models\ProductCategory;
    }
  }

  protected function availableTabModules()
  {
    return ['page', 'post', 'category'];
  }

  public function isAvailableTabModule()
  {

    if (in_array($this->type, $this->availableTabModules())) {
      $available = true;
    } else {
      $available = false;
    }

    return $available;
  }

  public function trashes()
  {
    $model = $this->getModel($this->type);
    $items = $model->onlyTrashed()->get();

    return $items;
  }
}
