<?php

namespace App\Policies;

use App\Models\Trash;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class AdminTrashPolicy
{
    use HandlesAuthorization;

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
     * @param  \App\Models\Trash  $trash
     * @return mixed
     */
    public function view(User $user, Trash $trash = null)
    {
        return $user->isOwner() || $user->isAdmin() || $user->isManager();
    }
}
