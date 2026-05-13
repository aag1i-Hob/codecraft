<?php

namespace App\Policies;

use App\Models\Classroom;
use App\Models\User;

/**
 * Багш зөвхөн өөрийн ангиа ажиглах, удирдах эрхтэй.
 * Админ бүгдэнд хандах эрхтэй (override before()).
 */
class ClassroomPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isAdmin()) return true;
        return null;
    }

    public function view(User $user, Classroom $classroom): bool
    {
        return $user->id === $classroom->teacher_id;
    }

    public function update(User $user, Classroom $classroom): bool
    {
        return $user->id === $classroom->teacher_id;
    }

    public function delete(User $user, Classroom $classroom): bool
    {
        return $user->id === $classroom->teacher_id;
    }

    /** Тус ангид сурагчтай харьцах эрхтэй эсэх. */
    public function manageStudents(User $user, Classroom $classroom): bool
    {
        return $user->id === $classroom->teacher_id;
    }
}
