<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Wkp;

class WkpPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(?User $user): bool
    {
        return true; // Anyone can view public directory
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(?User $user, Wkp $wkp): bool
    {
        if ($wkp->published) {
            return true;
        }

        // Unpublished WKPs only visible to Admin or Researcher
        return $user && ($user->isAdmin() || $user->isResearcher());
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Wkp $wkp): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Wkp $wkp): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can verify the model.
     */
    public function verify(User $user, Wkp $wkp): bool
    {
        return $user->isAdmin();
    }
}

