<?php

namespace App\Policies;

use App\Models\AiDocument;
use App\Models\User;

class AiDocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, AiDocument $aiDocument): bool
    {
        return $user->is($aiDocument->user);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, AiDocument $aiDocument): bool
    {
        return $user->is($aiDocument->user);
    }

    public function delete(User $user, AiDocument $aiDocument): bool
    {
        return $user->is($aiDocument->user);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, AiDocument $aiDocument): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, AiDocument $aiDocument): bool
    {
        return false;
    }
}
