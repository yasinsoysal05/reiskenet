<?php

namespace App\Observers;

use App\Models\Tab;
use Illuminate\Support\Facades\Log;

class TabObserver
{
    /**
     * Handle the Tab "created" event.
     *
     * @param  \App\Models\Tab  $tab
     * @return void
     */
    public function created(Tab $tab)
    {
        Log::channel('activity')->info('[ tab ] has been created. [ Id : '.$tab->id.' , title : '.$tab->title.' , itam_id : '.$tab->item_id.' , tab_type_id : '.$tab->tab_type_id.'] [ User : '.(auth()->user()?->email ?? 'sistem').' ]');
    }

    /**
     * Handle the Tab "updated" event.
     *
     * @param  \App\Models\Tab  $tab
     * @return void
     */
    public function updated(Tab $tab)
    {
        Log::channel('activity')->info('[ tab ] has been updated. [ Id : '.$tab->id.' , title : '.$tab->title.' , itam_id : '.$tab->item_id.' , tab_type_id : '.$tab->tab_type_id.'] [ User : '.(auth()->user()?->email ?? 'sistem').' ]');
    }

    /**
     * Handle the Tab "deleted" event.
     *
     * @param  \App\Models\Tab  $tab
     * @return void
     */
    public function deleted(Tab $tab)
    {
        Log::channel('activity')->info('[ tab ] has been deleted. [ Id : '.$tab->id.' , title : '.$tab->title.' , itam_id : '.$tab->item_id.' , tab_type_id : '.$tab->tab_type_id.'] [ User : '.(auth()->user()?->email ?? 'sistem').' ]');
    }
}
