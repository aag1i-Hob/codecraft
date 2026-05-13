<?php
namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamSession;
use App\Models\ExamResponse;
use App\Models\Answer;
use App\Models\Question;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MockExamController extends Controller
{
    // ЭЕШ-ийн жинхэнэ хуваарь
    const EEX_BLUEPRINT = [
        'Математик'  => ['questions' => 30, 'minutes' => 60],
        'Монгол хэл' => ['questions' => 40, 'minutes' => 60],
        'Англи хэл'  => ['questions' => 40, 'minutes' => 60],
        'Физик'      => ['questions' => 30, 'minutes' => 50],
        'Хими'       => ['questions' => 30, 'minutes' => 50],
        'Биологи'    => ['questions' => 30, 'minutes' => 50],
        'Түүх'       => ['questions' => 30, 'minutes' => 50],
        'Газарзүй'   => ['questions' => 30, 'minutes' => 50],
    ];

    // ═══════════════════════════════════════════════════════════
    //  INDEX — 3 алхамт wizard: Хичээл → Жил → Хувилбар
    // ═══════════════════════════════════════════════════════════

    public function index(Request $request)
    {
        if (!Auth::user()->isPremium()) {
            return redirect()->route('premium.index')
                ->with('error', 'Шалгалт өгөхийн тулд Premium эрх шаардана.');
        }

        // ── Хичээлүүд (sidebar) ───────────────────────────────
        $subjects = Subject::where('is_active', true)
            ->withCount(['questions as eyesh_count' => fn($q) =>
                $q->where('source', 'eyesh_archive')->where('is_active', true)
            ])
            ->orderBy('sort_order')
            ->get();

        $selectedSubject = null;
        $availableYears  = collect();
        $variants        = [];
        $selectedYear    = null;

        // ── Алхам 2: жилүүд ───────────────────────────────────
        if ($request->subject) {
            $selectedSubject = Subject::find($request->subject);
            if ($selectedSubject) {
                $availableYears = Question::where('source', 'eyesh_archive')
                    ->where('is_active', true)
                    ->where('subject_id', $selectedSubject->id)
                    ->whereNotNull('year')
                    ->distinct()
                    ->orderByDesc('year')
                    ->pluck('year');
            }
        }

        // ── Алхам 3: хувилбарууд ──────────────────────────────
        if ($request->subject && $request->year) {
            $selectedYear = (int) $request->year;
            $dbVariants = Exam::where('type', 'mock')
                ->where('subject_id', $request->subject)
                ->where('eyesh_year', $request->year)
                ->where('is_active', true)
                ->whereNotNull('tags')
                ->pluck('tags')
                ->flatMap(fn($t) => explode(',', $t))
                ->map(fn($v) => strtoupper(trim($v)))
                ->filter(fn($v) => in_array($v, ['A','B','C','D','E']))
                ->unique()
                ->values();

            $variants = $dbVariants->isNotEmpty()
                ? $dbVariants->toArray()
                : ['A', 'B', 'C', 'D', 'E'];
        }

        // ── Өмнөх шалгалтуудын түүх ───────────────────────────
        $history = ExamSession::where('user_id', Auth::id())
            ->whereHas('exam', fn($q) => $q->where('type', 'mock'))
            ->with('exam.subject')
            ->latest()->take(10)->get();

        $blueprint = self::EEX_BLUEPRINT;

        return view('mock.index', compact(
            'subjects', 'selectedSubject', 'availableYears',
            'selectedYear', 'variants', 'history', 'blueprint'
        ));
    }

    // ═══════════════════════════════════════════════════════════
    //  START — хувилбар сонгоод шалгалт эхлүүлэх
    // ═══════════════════════════════════════════════════════════

    public function start(Request $request)
    {
        if (!Auth::user()->isPremium()) abort(403);

        $request->validate([
            'subject_id' => 'required|exists:subjects,id',
            'year'       => 'required|integer|min:2000|max:2030',
            'variant'    => 'nullable|in:A,B,C,D,E',
        ]);

        $subject = Subject::findOrFail($request->subject_id);

        $blueprint     = $this->blueprintFor($subject);
        $questionCount = $blueprint['questions'];
        $minutes       = $blueprint['minutes'];

        $query = Question::where('subject_id', $subject->id)
            ->where('is_active', true)
            ->where('source', 'eyesh_archive')
            ->where('year', $request->year);

        $questions = $query->inRandomOrder()->limit($questionCount)->pluck('id')->toArray();

        if (count($questions) < 3) {
            return back()->with('error',
                $request->year . ' оны ' . $subject->name_mn .
                ' хичээлд хангалттай ЭЕШ архивын асуулт байхгүй байна. (' .
                count($questions) . ' байна).'
            );
        }

        $exam = Exam::firstOrCreate(
            [
                'subject_id'          => $subject->id,
                'type'                => 'mock',
                'eyesh_year'          => $request->year,
                'use_fixed_questions' => false,
            ],
            [
                'title'            => $subject->name . ' Mock ' . $request->year,
                'title_mn'         => $request->year . ' оны ' . $subject->name_mn . ' Шалгалт',
                'duration_minutes' => $minutes,
                'total_questions'  => $questionCount,
                'passing_score'    => 60,
                'is_random'        => true,
                'is_active'        => true,
                'is_free'          => false,
            ]
        );

        $session = ExamSession::create([
            'user_id'         => Auth::id(),
            'exam_id'         => $exam->id,
            'status'          => 'in_progress',
            'question_order'  => $questions,
            'started_at'      => now(),
            'expires_at'      => now()->addMinutes($minutes),
            'total_questions' => count($questions),
            'variant'         => $request->variant,
            'draft_answers'   => [],
        ]);

        return redirect()->route('mock.take', $session);
    }

    /**
     * Admin-ы үүсгэсэн тодорхой mock exam-г эхлүүлэх
     */
    public function startExam(Request $request, Exam $exam)
    {
        if (!Auth::user()->isPremium()) abort(403, 'Premium эрх шаардана.');
        abort_if($exam->type !== 'mock', 404);
        abort_if(!$exam->is_active, 403, 'Энэ шалгалт идэвхгүй байна.');

        if ($exam->use_fixed_questions) {
            $questions = $exam->questions()->orderBy('exam_questions.order')->pluck('questions.id')->toArray();
        } else {
            $q = Question::where('is_active', true)->where('source', 'eyesh_archive');
            if ($exam->subject_id) $q->where('subject_id', $exam->subject_id);
            if ($exam->eyesh_year) $q->where('year', $exam->eyesh_year);
            $questions = $q->inRandomOrder()->limit($exam->total_questions)->pluck('id')->toArray();
        }

        if (count($questions) < 3) {
            return back()->with('error', 'Энэ шалгалтад хангалттай асуулт байхгүй байна.');
        }

        $session = ExamSession::create([
            'user_id'         => Auth::id(),
            'exam_id'         => $exam->id,
            'status'          => 'in_progress',
            'question_order'  => $questions,
            'started_at'      => now(),
            'expires_at'      => now()->addMinutes($exam->duration_minutes),
            'total_questions' => count($questions),
            'draft_answers'   => [],
        ]);

        return redirect()->route('mock.take', $session);
    }

    // ═══════════════════════════════════════════════════════════
    //  TAKE — бүх асуулт нэг хуудсанд, Prev/Next navigation
    // ═══════════════════════════════════════════════════════════

    public function take(ExamSession $session)
    {
        if ($session->user_id !== Auth::id()) abort(403);
        if ($session->status === 'completed') return redirect()->route('mock.results', $session);

        if ($session->expires_at && now()->greaterThan($session->expires_at)) {
            return $this->submit($session);
        }

        $questions = Question::with('answers')
            ->whereIn('id', $session->question_order)
            ->get()
            ->keyBy('id');

        $orderedQuestions = collect($session->question_order)
            ->map(fn($id) => $questions->get($id))
            ->filter();

        $draftAnswers = $session->draft_answers ?? [];

        $submittedAnswers = $session->responses()
            ->pluck('selected_answer_id', 'question_id')
            ->toArray();

        $savedAnswers = array_replace($draftAnswers, array_map('strval', $submittedAnswers));

        $remaining = max(0, now()->diffInSeconds($session->expires_at, false));

        return view('mock.take', compact(
            'session', 'orderedQuestions', 'savedAnswers',
            'submittedAnswers', 'draftAnswers', 'remaining'
        ));
    }

    // ═══════════════════════════════════════════════════════════
    //  SAVE DRAFT — AJAX, хуудас шинэчлэхгүйгээр хариулт хадгалах
    // ═══════════════════════════════════════════════════════════

    public function saveDraft(Request $request, ExamSession $session)
    {
        if ($session->user_id !== Auth::id()) abort(403);
        if ($session->status === 'completed') return response()->json(['ok' => false]);

        // answers must be keyed by question_id: { "670": "2682", "668": "2672", ... }
        $incoming = $request->input('answers', []);

        // Only keep keys that are valid question IDs belonging to this session
        $validQuestionIds = array_map('strval', $session->question_order);

        $filtered = array_filter(
            $incoming,
            fn($k) => in_array((string) $k, $validQuestionIds, true),
            ARRAY_FILTER_USE_KEY
        );

        // Merge into existing draft, overwriting by question_id key
        $draft = array_merge($session->draft_answers ?? [], $filtered);

        $session->update(['draft_answers' => $draft]);

        return response()->json(['ok' => true, 'saved' => count($draft)]);
    }

    // ═══════════════════════════════════════════════════════════
    //  ANSWER — single question submit (legacy, still used)
    // ═══════════════════════════════════════════════════════════

    public function answer(Request $request, ExamSession $session)
    {
        if ($session->user_id !== Auth::id()) abort(403);
        if ($session->status === 'completed') return response()->json(['error' => 'done'], 400);

        $question      = Question::findOrFail((int) $request->question_id);
        $allAnswers    = Answer::where('question_id', $question->id)->get();
        $correctAnswer = $allAnswers->first(fn($a) => (bool) $a->is_correct);
        $isCorrect     = false;
        $selectedId    = $request->selected_answer_id ? (int) $request->selected_answer_id : null;

        if ($selectedId) {
            $selected  = $allAnswers->first(fn($a) => (int) $a->id === $selectedId);
            $isCorrect = $selected ? (bool) $selected->is_correct : false;
        }

        ExamResponse::updateOrCreate(
            ['exam_session_id' => $session->id, 'question_id' => $question->id],
            [
                'selected_answer_id' => $selectedId,
                'is_correct'         => $isCorrect,
                'time_spent_seconds' => (int)($request->time_spent_seconds ?? 0),
            ]
        );

        return response()->json([
            'is_correct' => $isCorrect,
            'correct_id' => $correctAnswer ? (int) $correctAnswer->id : null,
        ]);
    }

    // ═══════════════════════════════════════════════════════════
    //  SUBMIT — draft → ExamResponse болгон хадгалж дуусгах
    // ═══════════════════════════════════════════════════════════

    public function submit(ExamSession $session)
    {
        if ($session->user_id !== Auth::id()) abort(403);
        if ($session->status === 'completed') return redirect()->route('mock.results', $session);

        $draft          = $session->draft_answers ?? [];
        $validQuestionIds = $session->question_order;

        if (!empty($draft)) {
            foreach ($draft as $questionId => $answerId) {
                $questionId = (int) $questionId;
                $answerId   = $answerId ? (int) $answerId : null;

                // Skip invalid or zero question IDs
                if ($questionId <= 0) continue;

                // Skip questions that don't belong to this session
                if (!in_array($questionId, $validQuestionIds)) continue;

                // Skip already submitted responses
                if ($session->responses()->where('question_id', $questionId)->exists()) continue;

                $allAnswers    = Answer::where('question_id', $questionId)->get();
                $correctAnswer = $allAnswers->first(fn($a) => (bool) $a->is_correct);
                $isCorrect     = false;

                if ($answerId) {
                    $selected  = $allAnswers->first(fn($a) => (int) $a->id === $answerId);
                    $isCorrect = $selected ? (bool) $selected->is_correct : false;
                }

                ExamResponse::create([
                    'exam_session_id'    => $session->id,
                    'question_id'        => $questionId,
                    'selected_answer_id' => $answerId,
                    'is_correct'         => $isCorrect,
                ]);
            }
        }

        $responses  = $session->responses()->with('question')->get();
        $correct    = $responses->where('is_correct', true)->count();
        $total      = count($session->question_order);
        $percentage = $total > 0 ? round($correct / $total * 100, 1) : 0;

        $eyeshScore = 0;
        if ($session->exam?->subject) {
            $eyeshScore = $session->exam->subject->calcEyeshScore($correct, $total);
        }

        $session->update([
            'status'       => 'completed',
            'score'        => $correct,
            'percentage'   => $percentage,
            'eyesh_score'  => $eyeshScore,
            'completed_at' => now(),
            'time_taken'   => now()->diffInSeconds($session->started_at),
        ]);

        Auth::user()->addXp(50, 'mock_exam_complete', $session);
        return redirect()->route('mock.results', $session);
    }

    // ═══════════════════════════════════════════════════════════
    //  RESULTS
    // ═══════════════════════════════════════════════════════════

    public function results(ExamSession $session)
    {
        if ($session->user_id !== Auth::id()) abort(403);
        $session->load('responses.question.answers', 'exam.subject');

        $wrongByTopic = $session->responses
            ->where('is_correct', false)
            ->groupBy(fn($r) => $r->question->topic?->name_mn ?? 'Бусад');

        $byDifficulty = $session->responses->groupBy(fn($r) => $r->question->difficulty);

        $yearComparison = ExamSession::where('user_id', Auth::id())
            ->where('status', 'completed')
            ->whereHas('exam', fn($q) => $q->where('type', 'mock')
                ->where('subject_id', $session->exam->subject_id))
            ->with('exam')
            ->latest()->take(5)->get();

        return view('mock.results', compact('session', 'wrongByTopic', 'byDifficulty', 'yearComparison'));
    }

    // ─── Helper ───────────────────────────────────────────────

    private function blueprintFor(Subject $subject): array
    {
        foreach (self::EEX_BLUEPRINT as $name => $info) {
            if (str_contains($subject->name_mn ?? '', $name) ||
                str_contains($subject->name ?? '', $name)) {
                return $info;
            }
        }
        return ['questions' => 30, 'minutes' => 50];
    }
}