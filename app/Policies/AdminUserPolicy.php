<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class AdminUserPolicy
{
    use HandlesAuthorization;

    /** Kullanıcıları yönetebilir mi: site sahibi herkesi, yönetici (admin) site sahibi dışındakileri. */
    private function manages(User $user, User $model): bool
    {
        return $user->isOwner() || ($user->isAdmin() && ! $model->isOwner());
    }

    public function view(User $user, User $model = null)
    {
        return $user->isOwner() || $user->isAdmin() || $user->isManager();
    }

    public function create(User $user)
    {
        return $user->isOwner() || $user->isAdmin();
    }

    public function update(User $user, User $model)
    {
        return $user->id === $model->id || $this->manages($user, $model);
    }

    public function changeRole(User $user, User $model)
    {
        return $user->id !== $model->id && ! $model->isOwner() && $this->manages($user, $model);
    }

    public function delete(User $user, User $model)
    {
        return $user->id !== $model->id && $this->manages($user, $model);
    }

    public function updatePwd(User $user, User $model)
    {
        return $user->id === $model->id || $this->manages($user, $model);
    }
}
