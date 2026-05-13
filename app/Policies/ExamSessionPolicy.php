<?php

namespace App\Policies;

use App\Models\ExamSession;
use App\Models\User;

class ExamSessionPolicy
{
    /**
     * Students can only view/interact with their own sessions.
     * Admins can view all.
     */
    public function view(User $user, ExamSession $session): bool
    {
        return $user->id === $session->user_id || $user->isAdmin();
    }
}
