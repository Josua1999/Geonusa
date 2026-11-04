<?php

namespace App\Policies;

use App\Enums\AccessLevel;
use App\Models\Dataset;
use App\Models\User;

class DatasetPolicy
{
    /**
     * Determine whether the user can view the dataset metadata.
     */
    public function view(?User $user, Dataset $dataset): bool
    {
        // Public metadata is visible to everyone
        if ($dataset->access_level === AccessLevel::Public) {
            return true;
        }

        if (! $user) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($dataset->access_level === AccessLevel::Registered) {
            return true;
        }

        if ($dataset->access_level === AccessLevel::Researcher) {
            return $user->isResearcher() || $user->hasRole(User::ROLE_PARTNER);
        }

        if ($dataset->access_level === AccessLevel::Partner) {
            return $user->hasRole(User::ROLE_PARTNER);
        }

        return false;
    }

    /**
     * Determine whether the user can download the dataset file/data.
     */
    public function download(?User $user, Dataset $dataset): bool
    {
        if ($dataset->access_level === AccessLevel::Public) {
            return true;
        }

        if (! $user) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($dataset->access_level === AccessLevel::Registered) {
            return true;
        }

        if ($dataset->access_level === AccessLevel::Researcher) {
            return $user->isResearcher() || $user->hasRole(User::ROLE_PARTNER);
        }

        if ($dataset->access_level === AccessLevel::Partner) {
            return $user->hasRole(User::ROLE_PARTNER);
        }

        return false;
    }
}
