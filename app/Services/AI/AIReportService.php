<?php

namespace App\Services\AI;

use App\Models\Classroom;
use App\Models\ExamSession;
use App\Models\User;
use App\Models\UserWeakTopic;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * AI үүсгэсэн тайлан — сурагч болон ангийн.
 *
 * Controller-аас prompt бүтээх ажлыг энд төвлөрүүлсэн.
 */
class AIReportService
{
    public function __construct(
        private readonly OpenAIService $ai
    ) {}

    /** Сурагчид зориулсан богино тайлан. */
    public function studentReport(User $student): string
    {
        $weakTopics = UserWeakTopic::where('user_id', $student->id)
            ->with('topic.subject')
            ->where('accuracy_rate', '<', 60)
            ->orderBy('accuracy_rate')->take(8)->get();

        $avgScore = (int) round(
            ExamSession::where('user_id', $student->id)
                ->where('status', 'completed')->avg('percentage') ?? 0
        );

        $weakList = $weakTopics->map(
            fn ($wt) => ($wt->topic->name_mn ?? '?') . ': ' . round($wt->accuracy_rate) . '%'
        )->join(', ');

        $prompt = "Сурагч \"{$student->name}\"-ийн академик тойм.\n"
                . "• Дундаж оноо: {$avgScore}%\n"
                . ($weakList ? "• Сул сэдвүүд: {$weakList}\n" : '')
                . "Багш руу чиглэсэн 4-5 өгүүлбэртэй товч тайлан бич. "
                . "Мөн 2-3 өвөрмөц зөвлөгөө дурд. Монгол хэлээр.";

        return $this->callAI($prompt, 'Та боловсролын аналитикийн мэргэжилтэн.');
    }

    /** Ангид зориулсан дэлгэрэнгүй тайлан, мэдээллээр баялаг. */
    public function classroomReport(Classroom $classroom): array
    {
        $studentIds = $this->acceptedStudentIds($classroom);

        if ($studentIds->isEmpty()) {
            return [
                'error' => 'Ангид сурагч байхгүй. Эхлээд сурагчдыг урьж, нэгдэхийг хүлээнэ үү.',
            ];
        }

        $avgScore   = (float) round(
            ExamSession::whereIn('user_id', $studentIds)
                ->where('status', 'completed')->avg('percentage') ?? 0, 1
        );
        $totalExams = ExamSession::whereIn('user_id', $studentIds)
            ->where('status', 'completed')->count();

        $subjectStats = $this->subjectStats($studentIds);
        $weakTopics   = $this->weakTopics($studentIds);
        $students     = $this->studentRankings($classroom);

        $subjectList = $subjectStats->map(
            fn ($s) => $s->name_mn . ' ' . round($s->avg_score) . '%'
        )->join(', ');
        $weakList = $weakTopics->map(
            fn ($w) => ($w->topic->name_mn ?? '') . ' (' . round($w->avg_accuracy) . '%)'
        )->join(', ');

        $prompt = "\"{$classroom->name}\" ангийн {$studentIds->count()} сурагч.\n"
                . "• Дундаж оноо: {$avgScore}%\n"
                . "• Нийт шалгалт: {$totalExams}\n"
                . ($subjectList ? "• Хичээлүүд: {$subjectList}\n" : '')
                . ($weakList ? "• Сул сэдвүүд: {$weakList}\n" : '')
                . "5-6 өгүүлбэртэй товч тайлан, дараа нь 3-5 зөвлөгөө бич. Монгол хэлээр.";

        $advice = $this->callAI($prompt, 'Та боловсролын мэргэжилтэн.');

        return [
            'classroom'     => $classroom->name,
            'avg_score'     => $avgScore,
            'total_exams'   => $totalExams,
            'student_count' => $studentIds->count(),
            'subject_stats' => $subjectStats,
            'weak_topics'   => $weakTopics->map(fn ($w) => [
                'name'          => $w->topic->name_mn ?? '—',
                'subject'       => $w->topic->subject->name_mn ?? '',
                'avg_accuracy'  => round($w->avg_accuracy),
                'student_count' => $w->student_count,
            ]),
            'students'      => $students,
            'ai_advice'     => $advice,
        ];
    }

    // ─── Private helpers ──────────────────────────────────────

    private function acceptedStudentIds(Classroom $classroom)
    {
        try {
            return $classroom->students()->wherePivot('status', 'accepted')->pluck('users.id');
        } catch (\Throwable $e) {
            // status баган байхгүй — back-compat
            return $classroom->students()->pluck('users.id');
        }
    }

    private function subjectStats($studentIds)
    {
        return ExamSession::whereIn('user_id', $studentIds)
            ->where('status', 'completed')
            ->join('exams', 'exam_sessions.exam_id', '=', 'exams.id')
            ->join('subjects', 'exams.subject_id', '=', 'subjects.id')
            ->select(
                'subjects.name_mn',
                DB::raw('AVG(exam_sessions.percentage) as avg_score'),
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('subjects.id', 'subjects.name_mn')
            ->orderBy('avg_score')->get();
    }

    private function weakTopics($studentIds)
    {
        return UserWeakTopic::whereIn('user_id', $studentIds)
            ->with('topic.subject')
            ->select(
                'topic_id',
                DB::raw('AVG(accuracy_rate) as avg_accuracy'),
                DB::raw('COUNT(*) as student_count')
            )
            ->where('accuracy_rate', '<', 60)
            ->groupBy('topic_id')
            ->orderBy('avg_accuracy')->take(8)->get();
    }

    private function studentRankings(Classroom $classroom): array
    {
        return $classroom->students()->wherePivot('status', 'accepted')
            ->withAvg(['examSessions as avg_score' => fn ($q) => $q->where('status', 'completed')], 'percentage')
            ->withCount(['examSessions as exams_count' => fn ($q) => $q->where('status', 'completed')])
            ->orderByDesc('xp_points')
            ->get()
            ->map(fn ($s) => [
                'name'      => $s->name,
                'avg_score' => round($s->avg_score ?? 0),
                'exams'     => $s->exams_count ?? 0,
            ])->toArray();
    }

    private function callAI(string $prompt, string $system): string
    {
        try {
            return $this->ai->chat(
                [['role' => 'user', 'content' => $prompt]],
                $system
            );
        } catch (\Throwable $e) {
            Log::warning('AI report failed', ['error' => $e->getMessage()]);
            return 'AI тайлан үүсгэхэд алдаа гарлаа. Дахин оролдоно уу.';
        }
    }
}
