<?php

namespace App\Policies;

use App\Models\Tab;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class AdminTabPolicy
{
    use HandlesAuthorization;

    public function before(User $user, $ability) 
    {
        if ($user->isOwner() || $user->isAdmin() || $user->isManager()) {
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
     * @param  \App\Models\Tab  $tab
     * @return mixed
     */
    public function view(User $user, Tab $tab)
    {
        return true;
    }

    /**
     * Determine whether the user can create models.
     *
     * @param  \App\Models\User  $user
     * @return mixed
     */
    public function create(User $user)
    {
        return true;
    }

    /**
     * Determine whether the user can update the model.
     *
     * @param  \App\Models\User  $user
     * @param  \App\Models\Tab  $tab
     * @return mixed
     */
    public function update(User $user, Tab $tab)
    {
        return $user->id === $tab->user_id;
    }

    /**
     * Determine whether the user can delete the model.
     *
     * @param  \App\Models\User  $user
     * @param  \App\Models\Tab  $tab
     * @return mixed
     */
    public function delete(User $user, Tab $tab)
    {
        return $user->id === $tab->user_id;
    }

    /**
     * Determine whether the user can restore the model.
     *
     * @param  \App\Models\User  $user
     * @param  \App\Models\Tab  $tab
     * @return mixed
     */
    public function restore(User $user, Tab $tab)
    {
        //
    }

    /**
     * Determine whether the user can permanently delete the model.
     *
     * @param  \App\Models\User  $user
     * @param  \App\Models\Tab  $tab
     * @return mixed
     */
    public function forceDelete(User $user, Tab $tab)
    {
        return $user->id === $tab->user_id;
    }
}
