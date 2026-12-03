<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Campaign;
use App\Models\Institution;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CampaignPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function manageAny(User $user): bool
    {
        return $user->hasRole(UserRole::Admin) || $user->hasRole(UserRole::Institution);
    }

    public function viewPublic(?User $user, Campaign $campaign): Response
    {
        return $campaign->isPubliclyVisible() ? Response::allow() : Response::denyAsNotFound();
    }

    public function view(?User $user, Campaign $campaign): bool
    {
        return $user?->hasRole(UserRole::Admin)
            || $user?->representsInstitution($campaign->institution_id)
            || $campaign->isPubliclyVisible();
    }

    public function viewForInstitution(User $user, Institution $institution): bool
    {
        return $this->viewAny($user) || $user->representsInstitution($institution->id);
    }

    public function create(User $user, ?Institution $institution = null): bool
    {
        return $institution !== null
            && $institution->canPublishCampaigns()
            && $this->viewForInstitution($user, $institution);
    }

    public function update(User $user, Campaign $campaign): bool
    {
        return $this->viewAny($user) || $user->representsInstitution($campaign->institution_id);
    }

    public function delete(User $user, Campaign $campaign): bool
    {
        return $this->update($user, $campaign) && ! $campaign->donations()->exists();
    }
}
