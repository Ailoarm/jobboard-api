<?php

namespace App\Policies;

use App\Models\Application;
use App\Models\User;

class ApplicationPolicy
{
    public function updateStatus(User $user, Application $application): bool
    {
        return $user->isEmployer()
            && $user->company?->id === $application->jobListing->company_id;
    }
}
