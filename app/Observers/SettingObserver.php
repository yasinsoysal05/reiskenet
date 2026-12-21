<?php

namespace App\Observers;

use App\Models\Setting;
use Illuminate\Support\Facades\Log;

class SettingObserver
{
    /**
     * Handle the Setting "updated" event.
     *
     * @param  \App\Models\Setting  $setting
     * @return void
     */
    public function updated(Setting $setting)
    {
        Log::channel('activity')->info('[ setting ] has been updated. [ User : '.(auth()->user()?->email ?? 'sistem').' ]');
    }
}
