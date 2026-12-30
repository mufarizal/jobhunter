<?php

namespace App\Policies;

use App\Models\ConnectedBrowserSession;
use App\Models\User;

class ConnectedBrowserSessionPolicy
{
    public function view(User $user, ConnectedBrowserSession $session): bool
    {
        return $user->is($session->user);
    }

    public function update(User $user, ConnectedBrowserSession $session): bool
    {
        return $user->is($session->user);
    }

    public function delete(User $user, ConnectedBrowserSession $session): bool
    {
        return $user->is($session->user);
    }
}
