<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Services\Teacher\TeacherStatsService;
use Illuminate\Support\Facades\Auth;

/**
 * Бүх багшийн controller-ын суурь.
 *
 * Stats service-ийг inject хийдэг, ownership check-ийн helper олгоно.
 */
abstract class BaseTeacherController extends Controller
{
    protected TeacherStatsService $stats;

    public function __construct(TeacherStatsService $stats)
    {
        $this->stats = $stats;
    }

    /** Auth.user-ийн ID. */
    protected function uid(): int
    {
        return Auth::id();
    }

    /** Premium багш эсэхийг шалгана, биш бол abort. */
    protected function requirePremium(): void
    {
        abort_unless(
            Auth::user()->isPremium(),
            403,
            'Энэ хэсэг premium багшид зориулсан. Premium авахын тулд /teacher/premium хаягаар орно уу.'
        );
    }

    /** Кэшийг flush — CRUD-ын дараа дуудна. */
    protected function flushStats(): void
    {
        $this->stats->flush();
    }
}
