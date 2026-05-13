<?php
namespace App\Http\Controllers;

use App\Models\DailyChallenge;
use App\Models\ExamSession;
use App\Models\Subject;
use App\Models\UserWeakTopic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user   = Auth::user();
        $userId = $user->id;

        $recentSessions = ExamSession::where('user_id', $userId)
            ->where('status', 'completed')
            ->with('exam.subject')
            ->latest()->take(5)->get();

        $subjectPerformance = Subject::select('subjects.id','subjects.name','subjects.name_mn','subjects.icon','subjects.color')
            ->selectRaw('AVG(exam_sessions.percentage) as avg_score')
            ->join('exams', 'exams.subject_id', '=', 'subjects.id')
            ->join('exam_sessions', function($j) use ($userId) {
                $j->on('exam_sessions.exam_id', '=', 'exams.id')
                  ->where('exam_sessions.user_id', $userId)
                  ->where('exam_sessions.status', 'completed');
            })
            ->groupBy('subjects.id','subjects.name','subjects.name_mn','subjects.icon','subjects.color')
            ->get();

        $weeklyData = ExamSession::where('user_id', $userId)
            ->where('status', 'completed')
            ->where('created_at', '>=', now()->subDays(7))
            ->selectRaw('DATE(created_at) as date, AVG(percentage) as avg_score')
            ->groupBy('date')->orderBy('date')->get();

        $weakTopics = UserWeakTopic::where('user_id', $userId)
            ->where('accuracy_rate', '<', 60)
            ->where('total_attempts', '>=', 3)
            ->with('topic.subject')
            ->orderBy('accuracy_rate')
            ->take(5)->get();

        $activityData = ExamSession::where('user_id', $userId)
            ->where('status', 'completed')
            ->where('created_at', '>=', now()->subDays(49))
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->groupBy('date')->get();

        $dailyChallenge     = DailyChallenge::where('challenge_date', today())->with('question.answers')->first();
        $challengeCompleted = $dailyChallenge?->isCompletedByUser($userId) ?? false;

        $completed = ExamSession::where('user_id', $userId)->where('status','completed');
        $stats = [
            'total_exams'    => $completed->count(),
            'average_score'  => round($completed->avg('percentage') ?? 0, 1),
            'xp_points'      => $user->xp_points,
            'level'          => $user->level,
            'days_until_exam'=> $this->daysUntilExam(),
            'streak'         => $this->calculateStreak($userId),
        ];

        return view('dashboard.index', compact(
            'user','recentSessions','subjectPerformance','activityData',
            'weeklyData','weakTopics','dailyChallenge','challengeCompleted','stats'
        ));
    }

    private function daysUntilExam(): int
    {
        try {
            $dateStr = \Illuminate\Support\Facades\DB::table('app_settings')
                ->where('key', 'eyesh_date')->value('value');
            if (!$dateStr) {
                $y = now()->month >= 6 ? now()->year + 1 : now()->year;
                return max(0, (int) now()->diffInDays(\Carbon\Carbon::createFromDate($y, 5, 15), false));
            }
            return max(0, (int) now()->diffInDays(\Carbon\Carbon::parse($dateStr), false));
        } catch (\Exception $e) {
            return 0;
        }
    }

    private function calculateStreak(int $userId): int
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
