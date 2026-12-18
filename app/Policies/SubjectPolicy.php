<?php

namespace App\Policies;

use App\Models\User;

/**
 * Subjects and chapters are shared with real quizzes, so demo accounts may view but not change them.
 */
class SubjectPolicy
{
    public function create(User $user): bool
    {
        return ! $user->is_demo;
    }

    public function update(User $user): bool
    {
        return ! $user->is_demo;
    }

    public function delete(User $user): bool
    {
        return ! $user->is_demo;
    }

    public function deleteAny(User $user): bool
    {
        return ! $user->is_demo;
    }
}
