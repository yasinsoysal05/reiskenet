<?php

namespace App\Policies;

use App\Models\Contact;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class AdminContactPolicy
{
    use HandlesAuthorization;

    public function before(User $user, $ability) 
    {
        if ($user->isOwner() || $user->isAdmin() || $user->isManager() ) {
            return true;
        }
    }

    /**
     * Determine whether the user can view any models.
     *
     * @param  \App\Models\User  $user
     * @return mixed
     */
    public function viewAny(User $user)
    {
        //
    }

    /**
     * Determine whether the user can view the model.
     *
     * @param  \App\Models\User  $user
     * @param  \App\Models\Contact  $contact
     * @return mixed
     */
    public function view(User $user, Contact $contact = null)
    {
        return $user->isOwner() || $user->isAdmin() || $user->isManager();
    }

    /**
     * Determine whether the user can show the model.
     *
     * @param  \App\Models\User  $user
     * @param  \App\Models\Contact  $contact
     * @return mixed
     */
    public function show(User $user, Contact $contact)
    {
        return $user->isOwner() || $user->isAdmin() || $user->isManager();
    }

    /**
     * Determine whether the user can delete the model.
     *
     * @param  \App\Models\User  $user
     * @param  \App\Models\Contact  $contact
     * @return mixed
     */
    public function delete(User $user, Contact $contact)
    {
        return $user->isOwner() || $user->isAdmin() || $user->isManager();
    }
}
