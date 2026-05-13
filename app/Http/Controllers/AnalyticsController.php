<?php
namespace App\Http\Controllers;

use App\Models\ExamSession;
use App\Models\Subject;
use App\Models\UserWeakTopic;
use App\Models\XpTransaction;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function index()
    {
        $userId = Auth::id();
        $user   = Auth::user();

        // ── Сарын ахиц (6 сар) ───────────────────────────────
        $monthlyTrend = ExamSession::where('user_id', $userId)
            ->where('status', 'completed')
            ->where('created_at', '>=', now()->subMonths(6))
            ->selectRaw('DATE_FORMAT(created_at, "%Y-%m") as month,
                         AVG(percentage) as avg_score,
                         AVG(eyesh_score) as avg_eyesh,
                         COUNT(*) as count')
            ->groupBy('month')->orderBy('month')->get();

        // ── 7 хоногийн өдөр тус бүрийн оноо (хамгийн сүүлийн 4 долоо хоног) ─
        $weeklyProgress = ExamSession::where('user_id', $userId)
            ->where('status', 'completed')
            ->where('created_at', '>=', now()->subDays(28))
            ->selectRaw('DATE(created_at) as date,
                         AVG(percentage) as avg_score,
                         SUM(eyesh_score) as total_eyesh,
                         COUNT(*) as count')
            ->groupBy('date')->orderBy('date')->get();

        // ── Хичээл тус бүрийн гүйцэтгэл + 800 оноо ──────────
        $subjectStats = Subject::select(
                'subjects.id','subjects.name','subjects.name_mn',
                'subjects.icon','subjects.color','subjects.blueprint_weight'
            )
            ->selectRaw('AVG(exam_sessions.percentage) as avg_score,
                         AVG(exam_sessions.eyesh_score) as avg_eyesh,
                         MAX(exam_sessions.eyesh_score) as best_eyesh,
                         COUNT(exam_sessions.id) as total_exams,
                         MAX(exam_sessions.percentage) as best_score')
            ->join('exams', 'exams.subject_id', '=', 'subjects.id')
            ->join('exam_sessions', function ($j) use ($userId) {
                $j->on('exam_sessions.exam_id', '=', 'exams.id')
                  ->where('exam_sessions.user_id', $userId)
                  ->where('exam_sessions.status', 'completed');
            })
            ->groupBy('subjects.id','subjects.name','subjects.name_mn','subjects.icon','subjects.color','subjects.blueprint_weight')
            ->get();

        // ── Сул сэдвүүд (accuracy < 60%) ─────────────────────
        $weakTopics = UserWeakTopic::where('user_id', $userId)
            ->where('accuracy_rate', '<', 60)
            ->where('total_attempts', '>=', 3)
            ->with('topic.subject')
            ->orderBy('accuracy_rate')
            ->take(10)->get();

        // ── Хүчтэй сэдвүүд (accuracy >= 80%) ─────────────────
        $strongTopics = UserWeakTopic::where('user_id', $userId)
            ->where('accuracy_rate', '>=', 80)
            ->where('total_attempts', '>=', 3)
            ->with('topic.subject')
            ->orderByDesc('accuracy_rate')
            ->take(8)->get();

        // ── Идэвхийн heatmap (84 хоног) ──────────────────────
        $activityData = ExamSession::where('user_id', $userId)
            ->where('status', 'completed')
            ->where('created_at', '>=', now()->subDays(84))
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->groupBy('date')->get();

        // ── Оноогийн тархалт ──────────────────────────────────
        $scoreDistribution = ExamSession::where('user_id', $userId)
            ->where('status', 'completed')
            ->selectRaw('FLOOR(percentage/10)*10 as bracket, COUNT(*) as count')
            ->groupBy('bracket')->orderBy('bracket')->get();

        // ── Хамгийн сүүлийн 5 mock шалгалтын 800 оноо ────────
        $recentMockScores = ExamSession::where('user_id', $userId)
            ->where('status', 'completed')
            ->whereHas('exam', fn($q) => $q->where('type', 'mock'))
            ->with('exam.subject')
            ->latest()->take(10)->get();

        // ── XP түүх ───────────────────────────────────────────
        $xpHistory = XpTransaction::where('user_id', $userId)
            ->latest()->take(20)->get();

        // ── Ерөнхий статистик ─────────────────────────────────
        $completed   = ExamSession::where('user_id', $userId)->where('status', 'completed');
        $mockSessions= ExamSession::where('user_id', $userId)->where('status', 'completed')
            ->whereHas('exam', fn($q) => $q->where('type', 'mock'));

        $streak = $this->calcStreak($userId);

        // 800 оноогийн нийт авсан дундаж (mock шалгалтуудаас)
        $avgEyesh800 = round($mockSessions->avg('eyesh_score') ?? 0, 1);
        $bestEyesh800= round($mockSessions->max('eyesh_score') ?? 0, 1);

        // Хамгийн сүүлийн оноо vs. нэг сарын өмнөхтэй харьцуулах
        $latestScore = $completed->latest()->value('percentage') ?? 0;
        $monthAgoScore = ExamSession::where('user_id', $userId)
            ->where('status', 'completed')
            ->where('created_at', '<=', now()->subMonth())
            ->latest()->value('percentage') ?? 0;
        $scoreTrend = $latestScore - $monthAgoScore;

        // ЭЕШ огноо
        $eyeshDate    = \DB::table('app_settings')->where('key', 'eyesh_date')->value('value');
        $daysUntilExam= $eyeshDate ? max(0, now()->diffInDays(\Carbon\Carbon::parse($eyeshDate), false)) : null;

        $stats = [
            'total_exams'    => $completed->count(),
            'average_score'  => round($completed->avg('percentage') ?? 0, 1),
            'best_score'     => round($completed->max('percentage') ?? 0, 1),
            'total_xp'       => $user->xp_points,
            'level'          => $user->level,
            'streak'         => $streak,
            'badges_count'   => $user->badges()->count(),
            'avg_eyesh_800'  => $avgEyesh800,
            'best_eyesh_800' => $bestEyesh800,
            'score_trend'    => $scoreTrend,
            'days_until_exam'=> $daysUntilExam,
            'total_mock'     => $mockSessions->count(),
        ];

        return view('analytics.index', compact(
            'monthlyTrend', 'weeklyProgress', 'subjectStats',
            'activityData', 'weakTopics', 'strongTopics',
            'xpHistory', 'scoreDistribution', 'recentMockScores', 'stats'
        ));
    }

    private function calcStreak(int $userId): int
    {
        $dates = ExamSession::where('user_id', $userId)
            ->where('status', 'completed')
            ->selectRaw('DATE(created_at) as d')
            ->distinct()->orderByDesc('d')->pluck('d')
            ->map(fn($d) => \Carbon\Carbon::parse($d));

        $streak = 0;
        $check  = now()->startOfDay();
        foreach ($dates as $date) {
            if ($date->eq($check) || $date->eq($check->copy()->subDay())) {
                $streak++;
                $check = $date->copy()->subDay();
            } else break;
        }
        return $streak;
    }
}
