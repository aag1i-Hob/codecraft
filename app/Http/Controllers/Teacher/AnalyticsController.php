<?php

namespace App\Http\Controllers\Teacher;

use App\Models\ExamSession;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Багшийн аналитик хуудсууд.
 *
 *   • Subject analytics  — хичээл бүрийн дундаж
 *   • Learning analytics — нарийн pattern (цаг, өдөр, retention, improvement)
 *
 * Сайжруулалт:
 *   • Buggy `having + orWhere` query-г засаж, тус тусдаа хийсэн (at_risk).
 *   • Score distribution-г N+1 query-аас зайлсхийсэн (нэг groupBy query).
 */
class AnalyticsController extends BaseTeacherController
{
    /** Хичээл бүрийн дундаж — энгийн тойм. */
    public function subjects()
    {
        $studentIds = $this->stats->studentIds();

        $subjects = Subject::withCount(['exams as exam_count'])->get()
            ->map(function ($subject) use ($studentIds) {
                $subject->avg_score = round(
                    ExamSession::whereIn('user_id', $studentIds)
                        ->where('status', 'completed')
                        ->whereHas('exam', fn ($q) => $q->where('subject_id', $subject->id))
                        ->avg('percentage') ?? 0,
                    1
                );
                return $subject;
            });

        return view('teacher.analytics.subjects', compact('subjects'));
    }

    /** Суралцах хэв маягийн шинжилгээ. */
    public function learning(Request $request)
    {
        $studentIds = $this->stats->studentIds();
        $period     = (int) ($request->period ?? 30);
        $from       = now()->subDays($period);

        return view('teacher.analytics.learning', [
            'period'              => $period,
            'myStudentIds'        => $studentIds,
            'hourlyActivity'      => $this->hourlyActivity($studentIds, $from),
            'weekdayActivity'     => $this->weekdayActivity($studentIds, $from),
            'subjectPerformance'  => $this->subjectPerformance($studentIds, $from),
            'scoreDistribution'   => $this->scoreDistribution($studentIds, $from),
            'improvements'        => $this->improvements($studentIds),
            'retentionWeeks'      => $this->retentionWeeks($studentIds),
            'atRiskStudents'      => $this->atRiskStudents($studentIds),
        ]);
    }

    // ─── Private query builders ───────────────────────────────

    private function hourlyActivity($studentIds, $from)
    {
        return ExamSession::whereIn('user_id', $studentIds)
            ->where('created_at', '>=', $from)
            ->where('status', 'completed')
            ->selectRaw('HOUR(created_at) as hour, COUNT(*) as sessions, AVG(percentage) as avg_score')
            ->groupBy('hour')->orderBy('hour')->get();
    }

    private function weekdayActivity($studentIds, $from)
    {
        return ExamSession::whereIn('user_id', $studentIds)
            ->where('created_at', '>=', $from)
            ->where('status', 'completed')
            ->selectRaw('DAYOFWEEK(created_at) as dow, COUNT(*) as sessions, AVG(percentage) as avg_score')
            ->groupBy('dow')->orderBy('dow')->get();
    }

    private function subjectPerformance($studentIds, $from)
    {
        return DB::table('exam_responses')
            ->join('exam_sessions', 'exam_responses.exam_session_id', '=', 'exam_sessions.id')
            ->join('questions',     'exam_responses.question_id',    '=', 'questions.id')
            ->join('subjects',      'questions.subject_id',          '=', 'subjects.id')
            ->whereIn('exam_sessions.user_id', $studentIds)
            ->where('exam_sessions.created_at', '>=', $from)
            ->where('exam_sessions.status', 'completed')
            ->select(
                'subjects.id', 'subjects.name_mn', 'subjects.color',
                DB::raw('AVG(exam_responses.is_correct)*100 as accuracy'),
                DB::raw('COUNT(*) as attempts'),
                DB::raw('COUNT(DISTINCT exam_sessions.user_id) as student_count')
            )
            ->groupBy('subjects.id', 'subjects.name_mn', 'subjects.color')
            ->orderByDesc('accuracy')->get();
    }

    /**
     * Score distribution-г нэг query-ээр.
     * Өмнө 10 ширхэг query явдаг байсан.
     */
    private function scoreDistribution($studentIds, $from): array
    {
        $rows = ExamSession::whereIn('user_id', $studentIds)
            ->where('status', 'completed')
            ->where('created_at', '>=', $from)
            ->selectRaw('FLOOR(LEAST(percentage, 100) / 10) as bucket, COUNT(*) as cnt')
            ->groupBy('bucket')
            ->pluck('cnt', 'bucket');

        $distribution = [];
        for ($i = 0; $i <= 9; $i++) {
            $min = $i * 10;
            $max = $i === 9 ? 100 : $min + 9;
            $distribution[] = [
                'range' => $min . '–' . $max,
                'count' => (int) ($rows[$i] ?? 0),
            ];
        }
        return $distribution;
    }

    private function improvements($studentIds)
    {
        return User::whereIn('id', $studentIds)
            ->withCount(['examSessions as completed_exams' => fn ($q) => $q->where('status', 'completed')])
            ->having('completed_exams', '>=', 5)
            ->get()
            ->map(function ($student) {
                $first5avg = ExamSession::where('user_id', $student->id)
                    ->where('status', 'completed')->oldest()->take(5)->avg('percentage');
                $last5avg  = ExamSession::where('user_id', $student->id)
                    ->where('status', 'completed')->latest()->take(5)->avg('percentage');
                $student->first_avg   = round($first5avg ?? 0, 1);
                $student->last_avg    = round($last5avg ?? 0, 1);
                $student->improvement = round(($last5avg ?? 0) - ($first5avg ?? 0), 1);
                return $student;
            })
            ->sortByDesc('improvement')
            ->take(10)->values();
    }

    private function retentionWeeks($studentIds)
    {
        return collect(range(0, 3))->map(function ($w) use ($studentIds) {
            $start = now()->subWeeks($w + 1)->startOfWeek();
            $end   = now()->subWeeks($w)->endOfWeek();
            return [
                'week'   => 'W-' . ($w + 1),
                'active' => ExamSession::whereIn('user_id', $studentIds)
                    ->whereBetween('created_at', [$start, $end])
                    ->distinct('user_id')->count('user_id'),
                'total'  => $studentIds->count(),
            ];
        })->reverse()->values();
    }

    /**
     * "At-risk" сурагч — дундаж < 50% ЭСВЭЛ 14 хоног идэвхгүй.
     * Өмнөх buggy `orWhereIn` -> `whereDoesntHave` логикийг засаж, нэгтгэсэн.
     */
    private function atRiskStudents($studentIds)
    {
        // Хоёр бүлгийг тус тусад нь олоод нэгтгэнэ.
        $lowScoreIds = User::whereIn('id', $studentIds)
            ->whereHas('examSessions', fn ($q) => $q->where('status', 'completed'))
            ->withAvg(['examSessions as avg_score' => fn ($q) => $q->where('status', 'completed')], 'percentage')
            ->having('avg_score', '<', 50)
            ->pluck('id');

        $inactiveIds = User::whereIn('id', $studentIds)
            ->whereDoesntHave('examSessions', fn ($q) => $q->where('created_at', '>=', now()->subDays(14)))
            ->pluck('id');

        $allIds = $lowScoreIds->merge($inactiveIds)->unique();

        return User::whereIn('id', $allIds)
            ->withAvg(['examSessions as avg_score' => fn ($q) => $q->where('status', 'completed')], 'percentage')
            ->withCount(['examSessions as recent_count' => fn ($q) => $q->where('created_at', '>=', now()->subDays(14))])
            ->take(8)->get();
    }
}
