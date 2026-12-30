<?php

namespace App\Policies;

use App\Models\CvVersion;
use App\Models\User;

class CvVersionPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, CvVersion $cvVersion): bool
    {
        return $user->is($cvVersion->profile->user);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, CvVersion $cvVersion): bool
    {
        return $user->is($cvVersion->profile->user);
    }

    public function delete(User $user, CvVersion $cvVersion): bool
    {
        return $user->is($cvVersion->profile->user);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, CvVersion $cvVersion): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, CvVersion $cvVersion): bool
    {
        return false;
    }
}
