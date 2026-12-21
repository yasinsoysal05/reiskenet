<?php

namespace App\Observers;

use App\Models\Contact;
use Illuminate\Support\Facades\Log;

class ContactObserver
{
    /**
     * Handle the Contact "deleted" event.
     *
     * @param  \App\Models\Contact  $contact
     * @return void
     */
    public function deleted(Contact $contact)
    {
        Log::channel('activity')->info('[ contact ] has been deleted. [ Id : '.$contact->id.' , email : '.$contact->email.' ] [ User : '.(auth()->user()?->email ?? 'sistem').' ]');
    }
}
