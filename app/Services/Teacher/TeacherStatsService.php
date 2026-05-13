<?php

namespace App\Services\Teacher;

use App\Models\Classroom;
use App\Models\ExamSession;
use App\Models\Question;
use App\Models\User;
use App\Models\UserWeakTopic;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Багшийн самбарын статистик. Кэшлэгдсэн.
 *
 *   • Sidebar тоонууд      → 3 минут
 *   • Dashboard KPI         → 5 минут
 *   • Sub-stats (analytics) → 10 минут
 *
 * CRUD үйлдэл хийгдсэн үед flush() дуудна.
 */
class TeacherStatsService
{
    private const TTL_DASHBOARD = 300; // 5 мин
    private const TTL_SIDEBAR   = 180; // 3 мин

    /** Тухайн багшийн ангиудын ID-ууд. */
    public function classroomIds(?int $teacherId = null)
    {
        $teacherId ??= Auth::id();

        return Cache::remember(
            "teacher:{$teacherId}:classroom_ids",
            self::TTL_SIDEBAR,
            fn () => Classroom::where('teacher_id', $teacherId)->pluck('id')
        );
    }

    /** Тухайн багшийн accepted сурагчдын ID-ууд. */
    public function studentIds(?int $teacherId = null)
    {
        $teacherId ??= Auth::id();
        $classroomIds = $this->classroomIds($teacherId);

        return Cache::remember(
            "teacher:{$teacherId}:student_ids",
            self::TTL_SIDEBAR,
            function () use ($classroomIds) {
                try {
                    return DB::table('classroom_students')
                        ->whereIn('classroom_id', $classroomIds)
                        ->where('status', 'accepted')
                        ->pluck('user_id');
                } catch (\Throwable $e) {
                    return DB::table('classroom_students')
                        ->whereIn('classroom_id', $classroomIds)
                        ->pluck('user_id');
                }
            }
        );
    }

    /** Sidebar-д харагдах badge-уудын тоо. */
    public function sidebarBadges(?int $teacherId = null): array
    {
        $teacherId ??= Auth::id();

        return Cache::remember(
            "teacher:{$teacherId}:sidebar",
            self::TTL_SIDEBAR,
            function () use ($teacherId) {
                $classroomIds = $this->classroomIds($teacherId);

                $pendingInvites = DB::table('classroom_students')
                    ->whereIn('classroom_id', $classroomIds)
                    ->where('status', 'pending')->count();

                return [
                    'classrooms'      => $classroomIds->count(),
                    'students'        => $this->studentIds($teacherId)->count(),
                    'questions'       => Question::where('created_by', $teacherId)->count(),
                    'pending_invites' => $pendingInvites,
                    'unread_notif'    => DB::table('notifications')
                        ->where('notifiable_type', User::class)
                        ->where('notifiable_id', $teacherId)
                        ->whereNull('read_at')->count(),
                ];
            }
        );
    }

    /** Dashboard KPI-ууд. */
    public function dashboardStats(?int $teacherId = null): array
    {
        $teacherId ??= Auth::id();

        return Cache::remember(
            "teacher:{$teacherId}:dashboard",
            self::TTL_DASHBOARD,
            function () use ($teacherId) {
                $classroomIds = $this->classroomIds($teacherId);
                $studentIds   = $this->studentIds($teacherId);

                return [
                    'total_students'   => $studentIds->count(),
                    'active_today'     => User::whereIn('id', $studentIds)
                        ->whereHas('examSessions', fn ($q) => $q->whereDate('created_at', today()))
                        ->count(),
                    'exams_today'      => ExamSession::whereIn('user_id', $studentIds)
                        ->whereDate('created_at', today())
                        ->where('status', 'completed')->count(),
                    'avg_score'        => round(ExamSession::whereIn('user_id', $studentIds)
                        ->where('status', 'completed')->avg('percentage') ?? 0, 1),
                    'classroom_count'  => $classroomIds->count(),
                    'pending_count'    => DB::table('classroom_students')
                        ->whereIn('classroom_id', $classroomIds)
                        ->where('status', 'pending')->count(),
                    'my_questions'     => Question::where('created_by', $teacherId)->count(),
                    'my_exams'         => DB::table('exams')->where('created_by', $teacherId)->count(),
                ];
            }
        );
    }

    /** 7 хоногийн дундаж оноо/идэвхийн graph. */
    public function activityTrend(?int $teacherId = null, int $days = 7)
    {
        $teacherId ??= Auth::id();
        $studentIds = $this->studentIds($teacherId);

        return ExamSession::whereIn('user_id', $studentIds)
            ->where('status', 'completed')
            ->where('created_at', '>=', now()->subDays($days))
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count, AVG(percentage) as avg_score')
            ->groupBy('date')->orderBy('date')->get();
    }

    /** Хамгийн өргөн тархсан сул сэдвүүд. */
    public function topWeakTopics(?int $teacherId = null, int $limit = 6)
    {
        $teacherId ??= Auth::id();
        $studentIds = $this->studentIds($teacherId);

        return UserWeakTopic::with('topic.subject')
            ->whereIn('user_id', $studentIds)
            ->select(
                'topic_id',
                DB::raw('AVG(accuracy_rate) as avg_accuracy'),
                DB::raw('COUNT(*) as student_count')
            )
            ->where('accuracy_rate', '<', 60)
            ->groupBy('topic_id')->orderBy('avg_accuracy')->take($limit)->get();
    }

    /** CRUD-ийн дараа кэшийг цэвэрлэх. */
    public function flush(?int $teacherId = null): void
    {
        $teacherId ??= Auth::id();
        foreach (['classroom_ids', 'student_ids', 'sidebar', 'dashboard'] as $key) {
            Cache::forget("teacher:{$teacherId}:{$key}");
        }
    }
}
