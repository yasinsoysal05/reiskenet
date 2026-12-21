<?php

namespace App\Providers;

use App\Support\AnalyticsSnapshot;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class MenuServiceProvider extends ServiceProvider
{
  /**
   * Register services.
   */
  public function register(): void
  {
    //
  }

  /**
   * Bootstrap services.
   */
  public function boot(): void
  {
    $verticalMenuJson = file_get_contents(base_path('resources/menu/verticalMenu.json'));
    $verticalMenuData = json_decode($verticalMenuJson);

    // Share all menuData to all the views
    View::share('menuData', [$verticalMenuData]);

    // Yan menü her istekte durumuna göre süzülür: Google Analytics bağlı değilse analitik menüsü gösterilmez,
    // `badge_key` taşıyan öğelere canlı sayaç (okunmamış başvuru sayısı) eklenir.
    View::composer('layouts.sections.menu.verticalMenu', function ($view) use ($verticalMenuJson) {
      $menu = json_decode($verticalMenuJson);
      $badges = ['contacts_unread' => $this->unreadContacts()];
      $analytics = AnalyticsSnapshot::configured();

      $filter = function (array $items) use (&$filter, $badges, $analytics): array {
        $out = [];
        foreach ($items as $item) {
          if (($item->requires ?? null) === 'analytics' && ! $analytics) {
            continue;
          }
          if (isset($item->submenu)) {
            $item->submenu = $filter($item->submenu);
          }
          if (isset($item->badge_key)) {
            $count = (int) ($badges[$item->badge_key] ?? 0);
            if ($count > 0) {
              $item->badge = ['danger', $count > 99 ? '99+' : (string) $count];
            }
          }
          $out[] = $item;
        }

        return $out;
      };
      $items = $filter($menu->menu);

      // Altında öğe kalmayan başlıkları at.
      $clean = [];
      foreach ($items as $i => $item) {
        if (isset($item->menuHeader)) {
          $next = $items[$i + 1] ?? null;
          if ($next === null || isset($next->menuHeader)) {
            continue;
          }
        }
        $clean[] = $item;
      }
      $menu->menu = $clean;
      $view->with('menuData', [$menu]);
    });
  }

  protected function unreadContacts(): int
  {
    try {
      return \App\Models\Contact::query()->unread()->count();
    } catch (\Throwable $e) {
      return 0; // henüz taşınmamış veritabanı
    }
  }
}
