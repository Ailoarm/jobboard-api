<?php

namespace App\Policies;

use App\Models\JobListing;
use App\Models\User;

class JobListingPolicy
{
    public function create(User $user): bool
    {
        return $user->isEmployer();
    }

    public function update(User $user, JobListing $jobListing): bool
    {
        return $user->isEmployer() && $user->company?->id === $jobListing->company_id;
    }

    public function delete(User $user, JobListing $jobListing): bool
    {
        return $user->isEmployer() && $user->company?->id === $jobListing->company_id;
    }
}
