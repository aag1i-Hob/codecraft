<?php

namespace App\Policies;

use App\Models\Question;
use App\Models\User;

class QuestionPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isAdmin()) return true;
        return null;
    }

    public function view(User $user, Question $question): bool
    {
        return $user->id === $question->created_by;
    }

    public function update(User $user, Question $question): bool
    {
        return $user->id === $question->created_by;
    }

    public function delete(User $user, Question $question): bool
    {
        return $user->id === $question->created_by;
    }
}
