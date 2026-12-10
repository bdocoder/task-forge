<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function own(User $user, Project $project): bool
    {
        return $user->id === $project->owner_id;
    }

    public function belongTo(User $user, Project $project): bool
    {
        return $project->hasMember($user->id);
    }
}
