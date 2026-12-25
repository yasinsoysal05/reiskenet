<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Database\Eloquent\Model;

/**
 * Ürünler ve ürün kategorileri: sahip, yönetici ve müdür her şeyi yapar; editör yalnızca kendi eklediklerini düzenler / siler.
 */
class AdminProductPolicy
{
    use HandlesAuthorization;

    public function before(User $user, $ability)
    {
        if ($user->isOwner() || $user->isAdmin() || $user->isManager()) {
            return true;
        }
    }

    public function view(User $user, ?Model $item = null)
    {
        return true;
    }

    public function create(User $user)
    {
        return true;
    }

    public function update(User $user, Model $item)
    {
        return $user->id === $item->user_id;
    }

    public function archive(User $user, Model $item)
    {
        return $user->id === $item->user_id;
    }

    public function restore(User $user, Model $item)
    {
        return $user->id === $item->user_id;
    }

    public function forceDelete(User $user, Model $item)
    {
        return $user->id === $item->user_id;
    }

    public function delete(User $user, Model $item)
    {
        return $user->id === $item->user_id;
    }
}
