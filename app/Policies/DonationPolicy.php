<?php

namespace App\Policies;

use App\Enums\DonationStatus;
use App\Enums\UserRole;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Institution;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class DonationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function manageAny(User $user): bool
    {
        return $user->hasRole(UserRole::Admin) || $user->hasRole(UserRole::Institution);
    }

    public function viewForInstitution(User $user, Institution $institution): bool
    {
        return $this->viewAny($user) || $user->representsInstitution($institution->id);
    }

    public function viewOwn(User $user): bool
    {
        return $user->hasRole(UserRole::Donor);
    }

    public function view(User $user, Donation $donation): bool
    {
        return match ($user->role) {
            UserRole::Admin => $this->viewAny($user),
            UserRole::Institution => $user->representsInstitution($donation->campaign->institution_id),
            UserRole::Donor => $this->ownsDonation($user, $donation),
        };
    }

    public function create(User $user, ?Campaign $campaign = null): Response
    {
        if (! $campaign?->isPubliclyVisible()) {
            return Response::denyAsNotFound();
        }

        return $user->hasRole(UserRole::Donor) ? Response::allow() : Response::deny();
    }

    public function manageReceipt(User $user, Donation $donation): bool
    {
        return $this->viewAny($user) || $user->representsInstitution($donation->campaign->institution_id);
    }

    public function confirmReceipt(User $user, Donation $donation): bool
    {
        return $donation->status === DonationStatus::Pending
            && $this->manageReceipt($user, $donation);
    }

    public function cancel(User $user, Donation $donation): bool
    {
        return $donation->status === DonationStatus::Pending && $this->ownsDonation($user, $donation);
    }

    private function ownsDonation(User $user, Donation $donation): bool
    {
        return $this->viewOwn($user) && $user->id === $donation->user_id;
    }
}
