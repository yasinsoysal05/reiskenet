<?php

namespace App\Observers;

use App\Models\Menu;
use App\Events\Activity;

class MenuObserver
{
    /**
     * Handle the Menu "created" event.
     *
     * @param  \App\Models\Menu  $menu
     * @return void
     */
    public function created(Menu $menu)
    {
        event(new Activity($menu, 'created'));
    }
}
