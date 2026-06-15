<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\Project;
use App\Models\User;

class CategoryPolicy
{
    /**
     * Determine whether the user can view any categories.
     */
    public function viewAny(User $user, Project $project): bool
    {
        return $user->belongsToOrganization($project->organization);
    }

    /**
     * Determine whether the user can view the category.
     */
    public function view(User $user, Category $category): bool
    {
        return $user->belongsToOrganization($category->project->organization);
    }

    /**
     * Determine whether the user can create categories.
     */
    public function create(User $user, Project $project): bool
    {
        return $user->belongsToOrganization($project->organization);
    }

    /**
     * Determine whether the user can update the category.
     */
    public function update(User $user, Category $category): bool
    {
        return $user->belongsToOrganization($category->project->organization);
    }

    /**
     * Determine whether the user can delete the category.
     */
    public function delete(User $user, Category $category): bool
    {
        return $user->belongsToOrganization($category->project->organization);
    }
}
