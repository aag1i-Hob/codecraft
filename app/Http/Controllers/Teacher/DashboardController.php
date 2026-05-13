<?php

namespace App\Http\Controllers\Teacher;

use App\Models\Classroom;
use App\Models\ExamSession;
use Illuminate\Http\Request;

/**
 * Багшийн хянах самбар.
 *
 * Гол KPI, 7 хоногийн график, сүүлийн идэвх, ангиуд, шинээр нэмэгдсэн зүйл.
 * Кэш AdminStatsService-ийн адил (5 минут) хэрэглэнэ.
 */
class DashboardController extends BaseTeacherController
{
    public function index()
    {
        $stats          = $this->stats->dashboardStats();
        $activityTrend  = $this->stats->activityTrend(null, 7);
        $topWeakTopics  = $this->stats->topWeakTopics(null, 6);

        $classrooms = Classroom::where('teacher_id', $this->uid())
            ->withCount('students')
            ->latest()->take(5)->get();

        $recentActivity = ExamSession::whereIn('user_id', $this->stats->studentIds())
            ->with('user', 'exam.subject')
            ->where('status', 'completed')
            ->latest()->take(8)->get();

        return view('teacher.dashboard', compact(
            'stats', 'activityTrend', 'topWeakTopics',
            'classrooms', 'recentActivity'
        ));
    }

    /** Кэшийг гар-аар цэвэрлэх. */
    public function refreshCache(Request $request)
    {
        $this->flushStats();
        return back()->with('success', 'Статистикийн кэш цэвэрлэгдлээ.');
    }
}
