<?php

namespace App\Policies;

use App\Models\Media;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class AdminMediaPolicy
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
     * @param  \App\Models\Media  $media
     * @return mixed
     */
    public function view(User $user, Media $media = null)
    {
        return true;
    }

    public function update(User $user, Media $media)
    {
        return $user->id === $media->user_id;
    }

    public function delete(User $user, Media $media)
    {
        return $user->id === $media->user_id;
    }
}
