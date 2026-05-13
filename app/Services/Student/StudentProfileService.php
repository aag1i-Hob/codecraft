<?php

namespace App\Services\Student;

use App\Models\ExamResponse;
use App\Models\ExamSession;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Сурагчийн профайлын статистикийг тооцоолох service.
 *
 * Өмнө ProfileController-д бүх logic байсан, одоо энд төвлөрүүлсэн.
 * Cache: 5 минут (тестүүд ховор өгөгддөг тул удаан кэшлэж болно).
 */
class StudentProfileService
{
    private const TTL = 300; // 5 мин

    /** Үндсэн KPI тоонууд. */
    public function overviewStats(User $user): array
    {
        return Cache::remember(
            "profile:{$user->id}:overview",
            self::TTL,
            function () use ($user) {
                $sessions = ExamSession::where('user_id', $user->id)
                    ->where('status', 'completed')
                    ->get(['percentage', 'score', 'total_questions', 'time_taken', 'completed_at']);

                $totalExams     = $sessions->count();
                $totalQuestions = $sessions->sum('total_questions');
                $totalCorrect   = $sessions->sum('score');

                return [
                    'total_exams'     => $totalExams,
                    'total_questions' => $totalQuestions,
                    'total_correct'   => $totalCorrect,
                    'total_wrong'     => $totalQuestions - $totalCorrect,
                    'avg_percent'     => $totalExams > 0 ? round($sessions->avg('percentage'), 1) : 0,
                    'best_percent'    => $totalExams > 0 ? round($sessions->max('percentage'), 1) : 0,
                    'total_time'      => (int) $sessions->sum('time_taken'),
                ];
            }
        );
    }

    /** Сүүлийн N тест. */
    public function recentSessions(User $user, int $limit = 50)
    {
        return ExamSession::with(['exam.subject'])
            ->where('user_id', $user->id)
            ->where('status', 'completed')
            ->orderByDesc('completed_at')
            ->take($limit)->get();
    }

    /** Сэдэвээр групп. */
    public function subjectBreakdown(User $user)
    {
        return Cache::remember(
            "profile:{$user->id}:subjects",
            self::TTL,
            fn () =>
                ExamSession::with('exam.subject')
                    ->where('user_id', $user->id)
                    ->where('status', 'completed')
                    ->get()
                    ->filter(fn ($s) => $s->exam?->subject)
                    ->groupBy(fn ($s) => $s->exam->subject->name_mn ?? $s->exam->subject->name)
                    ->map(fn ($g) => [
                        'count' => $g->count(),
                        'avg'   => round($g->avg('percentage'), 1),
                        'best'  => round($g->max('percentage'), 1),
                        'color' => $g->first()->exam->subject->color ?? '#6366f1',
                        'icon'  => $g->first()->exam->subject->icon ?? '📖',
                    ])
                    ->sortByDesc('count')
                    ->take(8)
        );
    }

    /** Сүүлийн 14 өдрийн идэвх. */
    public function activityCalendar(User $user, int $days = 14): array
    {
        $sessions = ExamSession::where('user_id', $user->id)
            ->where('status', 'completed')
            ->where('completed_at', '>=', now()->subDays($days))
            ->get(['completed_at'])
            ->groupBy(fn ($s) => $s->completed_at->format('Y-m-d'))
            ->map->count();

        $result = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $result[$date] = $sessions->get($date, 0);
        }
        return $result;
    }

    /** Буруу хариулсан асуултууд (дахин ажиллах). */
    public function wrongQuestions(User $user, int $limit = 20)
    {
        return ExamResponse::with(['question.answers', 'question.subject', 'question.topic', 'selectedAnswer'])
            ->whereHas('examSession', fn ($q) => $q->where('user_id', $user->id))
            ->where('is_correct', false)
            ->whereNotNull('question_id')
            ->latest()
            ->take($limit * 2)->get()
            ->unique('question_id')
            ->take($limit)->values();
    }

    /** Шилдэг тестүүд (хамгийн өндөр оноотой). */
    public function topSessions(User $user, int $limit = 5)
    {
        return ExamSession::with('exam.subject')
            ->where('user_id', $user->id)
            ->where('status', 'completed')
            ->orderByDesc('percentage')
            ->take($limit)->get();
    }

    /** Mutation-ийн дараа cache flush. */
    public function flush(User $user): void
    {
        foreach (['overview', 'subjects'] as $key) {
            Cache::forget("profile:{$user->id}:{$key}");
        }
    }
}
