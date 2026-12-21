<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

use App\Models\Page;
use App\Models\User;
use App\Models\Media;
use App\Models\Category;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Module;
use App\Models\Tab;
use App\Models\Trash;
use App\Models\Menu;
use App\Models\Contact;
use App\Models\Product;
use App\Models\ProductCategory;

use App\Policies\AdminPagePolicy;
use App\Policies\AdminUserPolicy;
use App\Policies\AdminMediaPolicy;
use App\Policies\AdminCategoryPolicy;
use App\Policies\AdminPostPolicy;
use App\Policies\AdminSettingPolicy;
use App\Policies\AdminModulePolicy;
use App\Policies\AdminTabPolicy;
use App\Policies\AdminTrashPolicy;
use App\Policies\AdminMenuPolicy;
use App\Policies\AdminContactPolicy;
use App\Policies\AdminProductPolicy;

class AuthServiceProvider extends ServiceProvider
{
  /**
   * The policy mappings for the application.
   *
   * @var array
   */
  protected $policies = [
    Page::class => AdminPagePolicy::class,
    User::class => AdminUserPolicy::class,
    Media::class => AdminMediaPolicy::class,
    Category::class => AdminCategoryPolicy::class,
    Post::class => AdminPostPolicy::class,
    Setting::class => AdminSettingPolicy::class,
    Module::class => AdminModulePolicy::class,
    Tab::class => AdminTabPolicy::class,
    Trash::class => AdminTrashPolicy::class,
    Menu::class => AdminMenuPolicy::class,
    Contact::class => AdminContactPolicy::class,
    Product::class => AdminProductPolicy::class,
    ProductCategory::class => AdminProductPolicy::class,
  ];

  /**
   * Register any authentication / authorization services.
   *
   * @return void
   */
  public function boot()
  {
    $this->registerPolicies();
  }
}
