<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Institution;
use App\Models\User;

class InstitutionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Admin) || $user->hasRole(UserRole::Institution);
    }

    public function view(User $user, Institution $institution): bool
    {
        return $user->hasRole(UserRole::Admin) || $user->representsInstitution($institution->id);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function update(User $user, Institution $institution): bool
    {
        return $user->hasRole(UserRole::Admin) || $user->representsInstitution($institution->id);
    }

    public function manageStatus(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function manageRepresentatives(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function delete(): bool
    {
        return false;
    }
}
