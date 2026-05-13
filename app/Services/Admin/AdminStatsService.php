<?php

namespace App\Services\Admin;

use App\Models\Exam;
use App\Models\ExamSession;
use App\Models\Question;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\User;
use App\Models\XpTransaction;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Админы dashboard статистикийг cache-той тооцох service.
 *
 * Өмнө нь dashboard()-ийн дотор 15+ count() query явдаг байсныг
 * энд cache-тай болгож, мөн sidebar-т харагдах badge-ийн count-уудыг
 * энэхүү service-ээр дамжуулна (ингэснээр page render бүр query явахгүй).
 */
class AdminStatsService
{
    /** Үндсэн KPI карточуудын утга — 5 минут cache. */
    public function dashboardStats(): array
    {
        return Cache::remember('admin.dashboard.stats', now()->addMinutes(5), function () {
            $totalSessions  = ExamSession::where('status', 'completed')->count();
            $passedSessions = ExamSession::where('status', 'completed')
                ->where('percentage', '>=', 60)->count();

            return [
                // Хэрэглэгч
                'total_users'        => User::where('role', 'student')->count(),
                'new_users_today'    => User::where('role', 'student')->whereDate('created_at', today())->count(),
                'new_users_week'     => User::where('role', 'student')->where('created_at', '>=', now()->subDays(7))->count(),
                'total_teachers'     => User::where('role', 'teacher')->count(),
                'total_admins'       => User::where('role', 'admin')->count(),
                // Асуулт
                'total_questions'    => Question::count(),
                'eyesh_questions'    => Question::where('source', 'eyesh_archive')->count(),
                'practice_questions' => Question::where('source', 'practice')->count(),
                'pending_review'     => Question::where('review_status', 'pending')->count(),
                // Шалгалт
                'total_exams'        => Exam::count(),
                'mock_exams'         => Exam::where('type', 'mock')->count(),
                // Сесс
                'sessions_today'     => ExamSession::whereDate('created_at', today())->count(),
                'sessions_week'      => ExamSession::where('created_at', '>=', now()->subDays(7))->count(),
                // Оноо
                'avg_score'          => round(ExamSession::where('status', 'completed')->avg('percentage') ?? 0, 1),
                'pass_rate'          => $totalSessions > 0 ? round($passedSessions / $totalSessions * 100, 1) : 0,
                // Идэвх
                'active_today'       => ExamSession::whereDate('created_at', today())->distinct('user_id')->count('user_id'),
                'total_xp_given'     => XpTransaction::sum('amount') ?? 0,
                // Premium
                'premium_users'      => Subscription::where('status', 'active')
                                            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                                            ->distinct('user_id')->count('user_id'),
                'pending_subs'       => Subscription::where('status', 'pending')->count(),
            ];
        });
    }

    /** Sidebar дахь badge-ийн утгууд — 2 минут cache. */
    public function sidebarBadges(): array
    {
        return Cache::remember('admin.sidebar.badges', now()->addMinutes(2), fn () => [
            'questions'      => Question::count(),
            'exams'          => Exam::count(),
            'students'       => User::where('role', 'student')->count(),
            'pending_review' => Question::where('review_status', 'pending')->count(),
            'pending_subs'   => Subscription::where('status', 'pending')->count(),
        ]);
    }

    public function subjectStats()
    {
        return Cache::remember('admin.subject.stats', now()->addMinutes(10), fn () =>
            Subject::withCount('questions')
                ->withCount(['questions as eyesh_count'    => fn ($q) => $q->where('source', 'eyesh_archive')])
                ->withCount(['questions as practice_count' => fn ($q) => $q->where('source', 'practice')])
                ->withCount(['questions as easy_count'   => fn ($q) => $q->where('difficulty', 'easy')])
                ->withCount(['questions as medium_count' => fn ($q) => $q->where('difficulty', 'medium')])
                ->withCount(['questions as hard_count'   => fn ($q) => $q->where('difficulty', 'hard')])
                ->get()
        );
    }

    public function dailyActivity(int $days = 14)
    {
        return Cache::remember("admin.daily_activity.{$days}", now()->addMinutes(10), fn () =>
            ExamSession::selectRaw(
                'DATE(created_at) as date, COUNT(*) as count, AVG(percentage) as avg_score'
            )
                ->where('created_at', '>=', now()->subDays($days))
                ->where('status', 'completed')
                ->groupBy('date')->orderBy('date')->get()
        );
    }

    public function topStudents(int $limit = 5)
    {
        return Cache::remember("admin.top_students.{$limit}", now()->addMinutes(10), fn () =>
            User::where('role', 'student')->orderByDesc('xp_points')->take($limit)->get()
        );
    }

    public function recentSessions(int $limit = 10)
    {
        // Recent — cache хийхгүй (бодит цагт хэрэгтэй)
        return ExamSession::with('user', 'exam.subject')
            ->where('status', 'completed')
            ->latest()->take($limit)->get();
    }

    /** Live monitor data — 30 секунд cache (дашбоард болон API хоёрт ашиглана). */
    public function liveSnapshot(): array
    {
        return Cache::remember('admin.live.snapshot', now()->addSeconds(30), fn () => [
            'live_users'     => DB::table('sessions')->where('last_activity', '>=', now()->subMinutes(15)->timestamp)->count(),
            'sessions_today' => ExamSession::whereDate('created_at', today())->count(),
            'in_progress'    => ExamSession::where('status', 'in_progress')->where('created_at', '>=', now()->subHours(1))->count(),
            'avg_today'      => round(ExamSession::whereDate('created_at', today())->where('status', 'completed')->avg('percentage') ?? 0, 1),
            'pending_review' => Question::where('review_status', 'pending')->count(),
        ]);
    }

    /** Cache бүгдийг цэвэрлэх — admin өөрчлөлт хийх үед. */
    public function flush(): void
    {
        Cache::forget('admin.dashboard.stats');
        Cache::forget('admin.sidebar.badges');
        Cache::forget('admin.subject.stats');
        Cache::forget('admin.live.snapshot');
        for ($i = 7; $i <= 30; $i++) {
            Cache::forget("admin.daily_activity.{$i}");
        }
        for ($i = 5; $i <= 20; $i++) {
            Cache::forget("admin.top_students.{$i}");
        }
    }
}
