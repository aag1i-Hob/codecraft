<?php

namespace App\Policies;

use App\Models\Exam;
use App\Models\User;

class ExamPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isAdmin()) return true;
        return null;
    }

    public function view(User $user, Exam $exam): bool
    {
        return $user->id === $exam->created_by;
    }

    public function update(User $user, Exam $exam): bool
    {
        return $user->id === $exam->created_by;
    }

    public function delete(User $user, Exam $exam): bool
    {
        // Сурагч өгсөн шалгалт устгахгүй
        if ($exam->sessions()->exists()) return false;
        return $user->id === $exam->created_by;
    }

    /** Багш гар үнэлгээ хийх эрхтэй эсэх. */
    public function grade(User $user, Exam $exam): bool
    {
        return $user->id === $exam->created_by;
    }
}
