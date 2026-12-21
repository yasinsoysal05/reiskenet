<?php

namespace App\Providers;

use App\Models\Page;
use App\Models\Category;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Tab;
use App\Models\Menu;
use App\Models\Contact;
use App\Models\Subscribe;

use App\Observers\PageObserver;
use App\Observers\CategoryObserver;
use App\Observers\PostObserver;
use App\Observers\SettingObserver;
use App\Observers\TabObserver;
use App\Observers\MenuObserver;
use App\Observers\ContactObserver;
use App\Observers\SubscribeObserver;


use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

class EventServiceProvider extends ServiceProvider
{
  /**
   * The event to listener mappings for the application.
   *
   * @var array<class-string, array<int, class-string>>
   */
  protected $listen = [
    Registered::class => [
      SendEmailVerificationNotification::class,
    ],
  ];

  /**
   * Register any events for your application.
   */
  public function boot(): void
  {
    Page::observe(PageObserver::class);
    Category::observe(CategoryObserver::class);
    Post::observe(PostObserver::class);
    Setting::observe(SettingObserver::class);
    Tab::observe(TabObserver::class);
    Contact::observe(ContactObserver::class);
    Menu::observe(MenuObserver::class);
    Subscribe::observe(SubscribeObserver::class);
  }

  /**
   * Determine if events and listeners should be automatically discovered.
   */
  public function shouldDiscoverEvents(): bool
  {
    return false;
  }
}
