<?php
namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamSession;
use App\Models\ExamResponse;
use App\Models\Question;
use App\Models\Answer;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\UserWeakTopic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ExamController extends Controller
{
    // ═══════════════════════════════════════════════════════════
    //  ТЕСТ BUILDER — хэрэглэгч өөрөө тест тохируулан үүсгэнэ
    // ═══════════════════════════════════════════════════════════

    /**
     * Тест builder хуудас:
     *  - Хичээл сонгох sidebar
     *  - Topic chip шүүлт
     *  - Difficulty шүүлт
     *  - Тестийн асуултын тоо тохируулах
     *  - "Тест эхлүүлэх" товч → startCustom()
     */
    public function index(Request $request)
    {
        // ── Ангийн шалгалтууд ─────────────────────────────────
        $classroomExams = collect();
        $myClassroomIds = DB::table('classroom_students')
            ->where('user_id', Auth::id())
            ->where('status', 'accepted')
            ->pluck('classroom_id');

        if ($myClassroomIds->isNotEmpty()) {
            $classroomExams = Exam::with('subject', 'classroom')
                ->whereIn('classroom_id', $myClassroomIds)
                ->where('is_active', true)
                ->latest()->get();
        }

        // ── Хичээлүүд + topics + questions (eager load) ───────
        $subjects = Subject::where('is_active', true)
            ->with(['topics' => function ($q) {
                $q->where('is_active', true)
                  ->orderBy('sort_order')
                  ->withCount(['questions as q_count' => fn($qq) =>
                      $qq->where('source', 'practice')->where('is_active', true)
                  ])
                  ->with(['questions' => function ($qq) {
                      $qq->where('source', 'practice')
                         ->where('is_active', true)
                         ->with('answers')
                         ->orderBy('difficulty')
                         ->orderBy('id');
                  }]);
            }])
            ->withCount(['questions as q_count' => fn($q) =>
                $q->where('source', 'practice')->where('is_active', true)
            ])
            ->orderBy('sort_order')
            ->get();

        $user       = Auth::user();
        $todayCount = $user->todayExamCount();
        $canTake    = $user->canTakeExam();

        return view('exams.index', compact(
            'subjects', 'todayCount', 'canTake', 'classroomExams'
        ));
    }

    /**
     * Хэрэглэгчийн тохируулсан параметрээр ADAPTIVE тест үүсгэж эхлүүлэх.
     *
     * Adaptive логик:
     *  - UserWeakTopic-оос тухайн хэрэглэгчийн accuracy_rate авна
     *  - accuracy < 50%  → хялбар асуулт илүү авна (70% easy/medium, 30% hard)
     *  - accuracy 50–75% → холимог (33% easy, 34% medium, 33% hard)
     *  - accuracy > 75%  → хэцүү асуулт илүү авна (20% easy, 30% medium, 50% hard)
     *  - Хэрэглэгч difficulty тохируулсан бол adaptive-г дарж тэр difficulty-г ашиглана
     */
    public function startCustom(Request $request)
    {
        $user = Auth::user();

        if (!$user->canTakeExam()) {
            return back()->with('error', 'Өнөөдрийн ' . config('eyesh.daily_exam_limit', 3) . ' тестийн хязгаарт хүрсэн байна.');
        }

        $subjectId  = (int) $request->subject_id;
        $topicId    = $request->topic_id ? (int) $request->topic_id : null;

        // Available count-оор max хязгаарлах
        $availQ = Question::where('source', 'practice')->where('is_active', true)
            ->where('subject_id', $subjectId);
        if ($topicId) $availQ->where('topic_id', $topicId);
        $availCount = $availQ->count();
        $maxCount   = max(5, min(60, $availCount));

        $request->validate([
            'subject_id'  => 'required|exists:subjects,id',
            'topic_id'    => 'nullable|exists:topics,id',
            'difficulty'  => 'nullable|in:easy,medium,hard',
            'count'       => 'required|integer|min:1|max:' . $maxCount,
        ]);

        $count = min((int) $request->count, $availCount);
        $fixedDiff  = $request->difficulty; // null бол adaptive

        // ── Adaptive difficulty тооцоолол ─────────────────────
        $adaptiveMode = false;
        $diffRatios   = ['easy' => 1, 'medium' => 1, 'hard' => 1]; // default equal

        if (!$fixedDiff) {
            $adaptiveMode = true;

            // Тухайн topic эсвэл subject-ийн accuracy авах
            $accuracy = $this->getUserAccuracy($user->id, $subjectId, $topicId);

            if ($accuracy !== null) {
                if ($accuracy < 50) {
                    // Сул — хялбар/дунд асуулт илүү
                    $diffRatios = ['easy' => 4, 'medium' => 3, 'hard' => 1];
                } elseif ($accuracy < 75) {
                    // Дунд — холимог
                    $diffRatios = ['easy' => 2, 'medium' => 3, 'hard' => 2];
                } else {
                    // Хүчтэй — хэцүү асуулт илүү
                    $diffRatios = ['easy' => 1, 'medium' => 2, 'hard' => 4];
                }
            }
        }

        // ── Асуулт сонгох ──────────────────────────────────────
        $questions = $this->selectAdaptiveQuestions(
            $subjectId, $topicId, $fixedDiff, $diffRatios, $count
        );

        if (count($questions) < 1) {
            return back()->with('error', 'Сонгосон нөхцөлд тохирсон асуулт олдсонгүй. Шүүлтээ өөрчилнэ үү.');
        }

        // ── Exam placeholder ──────────────────────────────────
        $subject = Subject::find($subjectId);
        $topic   = $topicId ? Topic::find($topicId) : null;

        $exam = Exam::firstOrCreate(
            ['subject_id' => $subjectId, 'type' => 'practice', 'title' => '__custom_' . $subjectId],
            [
                'title_mn'           => ($subject->name_mn ?? 'Тест') . ' — Тест',
                'difficulty'         => $fixedDiff ?? 'mixed',
                'duration_minutes'   => max(10, $count),
                'total_questions'    => 30,
                'is_active'          => true,
                'is_free'            => true,
                'is_random'          => true,
                'show_answers_after' => true,
                'created_by'         => 1,
            ]
        );

        $session = ExamSession::create([
            'user_id'         => $user->id,
            'exam_id'         => $exam->id,
            'status'          => 'in_progress',
            'question_order'  => $questions,
            'started_at'      => now(),
            'expires_at'      => null, // Practice тест цаггүй
            'total_questions' => count($questions),
            'draft_answers'   => [],
        ]);

        // Adaptive мэдэгдэл session-д хадгалах
        if ($adaptiveMode) {
            $acc    = $this->getUserAccuracy($user->id, $subjectId, $topicId);
            $label  = $acc === null ? 'Анхны тест' :
                ($acc < 50 ? 'Хялбарлагдсан' : ($acc < 75 ? 'Тэнцвэртэй' : 'Хэцүүлэгдсэн'));
            session(['adaptive_label' => $label, 'adaptive_accuracy' => $acc]);
        }

        return redirect()->route('exams.take', $session);
    }

    /**
     * Adaptive асуулт сонгогч
     */
    private function selectAdaptiveQuestions(
        int $subjectId, ?int $topicId, ?string $fixedDiff,
        array $diffRatios, int $total
    ): array {
        if ($fixedDiff) {
            // Тогтмол difficulty
            $q = Question::where('source', 'practice')->where('is_active', true)
                ->where('subject_id', $subjectId)->where('difficulty', $fixedDiff);
            if ($topicId) $q->where('topic_id', $topicId);
            return $q->inRandomOrder()->limit($total)->pluck('id')->toArray();
        }

        // Adaptive: ratio-оор хуваан авах
        $totalRatio = array_sum($diffRatios);
        $result     = [];

        foreach ($diffRatios as $diff => $ratio) {
            $need = (int) round($total * $ratio / $totalRatio);
            if ($need < 1) continue;

            $q = Question::where('source', 'practice')->where('is_active', true)
                ->where('subject_id', $subjectId)->where('difficulty', $diff);
            if ($topicId) $q->where('topic_id', $topicId);

            $ids = $q->inRandomOrder()->limit($need)->pluck('id')->toArray();
            $result = array_merge($result, $ids);
        }

        // Хэрэв дутуу бол үлдсэнийг difficulty-гүйгээр нөхөх
        if (count($result) < $total) {
            $existing = count($result);
            $need     = $total - $existing;
            $q = Question::where('source', 'practice')->where('is_active', true)
                ->where('subject_id', $subjectId)
                ->whereNotIn('id', $result);
            if ($topicId) $q->where('topic_id', $topicId);
            $extra = $q->inRandomOrder()->limit($need)->pluck('id')->toArray();
            $result = array_merge($result, $extra);
        }

        // Санамсаргүй дараалалд оруулах
        shuffle($result);
        return array_slice($result, 0, $total);
    }

    /**
     * Хэрэглэгчийн accuracy_rate тооцоолох (topic эсвэл subject-ийн дундаж)
     */
    private function getUserAccuracy(int $userId, int $subjectId, ?int $topicId): ?float
    {
        if ($topicId) {
            $wt = UserWeakTopic::where('user_id', $userId)
                ->where('topic_id', $topicId)
                ->where('total_attempts', '>=', 3)
                ->value('accuracy_rate');
            if ($wt !== null) return (float) $wt;
        }

        // Subject-ийн бүх topic-ийн дундаж
        $avg = UserWeakTopic::where('user_id', $userId)
            ->where('total_attempts', '>=', 3)
            ->whereHas('topic', fn($q) => $q->where('subject_id', $subjectId))
            ->avg('accuracy_rate');

        return $avg !== null ? (float) $avg : null;
    }

    // ═══════════════════════════════════════════════════════════
    //  АНГИЙН ШАЛГАЛТ (classroom exam) — өмнөхтэй адил
    // ═══════════════════════════════════════════════════════════

    public function start(Request $request, Exam $exam)
    {
        $user = Auth::user();

        if ($exam->type === 'mock') {
            return redirect()->route('mock.index')
                ->with('error', 'Mock шалгалтыг Шалгалт хэсгээс эхлүүлнэ үү.');
        }

        if (!$exam->is_free && !$user->isPremium()) {
            return redirect()->route('premium.index')
                ->with('error', 'Энэ тест Premium эрх шаардана.');
        }

        if (!$user->canTakeExam()) {
            return back()->with('error', 'Өнөөдрийн тестийн хязгаарт хүрсэн байна.');
        }

        if (!$exam->is_active) return back()->with('error', 'Энэ тест идэвхгүй байна.');

        if ($exam->use_fixed_questions) {
            $questions = $exam->questions()->orderBy('exam_questions.order')->pluck('questions.id')->toArray();
        } else {
            $q = Question::where('is_active', true)->where('source', 'practice');
            if ($exam->subject_id) $q->where('subject_id', $exam->subject_id);
            $questions = $q->inRandomOrder()->limit($exam->total_questions)->pluck('id')->toArray();
        }

        if (count($questions) < 1) {
            return back()->with('error', 'Энэ тестэд хангалттай асуулт байхгүй байна.');
        }

        $session = ExamSession::create([
            'user_id'         => $user->id,
            'exam_id'         => $exam->id,
            'status'          => 'in_progress',
            'question_order'  => $questions,
            'started_at'      => now(),
            'expires_at'      => now()->addMinutes($exam->duration_minutes),
            'total_questions' => count($questions),
        ]);

        return redirect()->route('exams.take', $session);
    }

    // ═══════════════════════════════════════════════════════════
    //  ТЕСТ ӨГӨХ / ХАРИУЛТ / ИЛГЭЭХ / ДҮН
    // ═══════════════════════════════════════════════════════════

    // ═══════════════════════════════════════════════════════════
    //  SAVE DRAFT — AJAX хариулт алдагдахаас хамгаалах
    // ═══════════════════════════════════════════════════════════

    public function saveDraft(Request $request, ExamSession $session)
    {
        if ($session->user_id !== Auth::id()) abort(403);
        if ($session->status === 'completed') return response()->json(['ok' => false]);

        $answers = $request->input('answers', []);
        // array_merge нь numeric string key-ийг reindex хийдэг тул union operator ашиглана
        $existing = $session->draft_answers ?? [];
        $draft    = $answers + $existing; // шинэ хариулт давамгайлна

        // Зөвхөн энэ session-ийн question_order-д байгаа question_id-уудын хариультыг хадгална
        $validIds = array_map('strval', $session->question_order ?? []);
        $draft    = array_filter($draft, fn($k) => in_array($k, $validIds, true), ARRAY_FILTER_USE_KEY);

        $session->update(['draft_answers' => $draft]);

        return response()->json(['ok' => true, 'saved' => count(array_filter($draft))]);
    }

    // ═══════════════════════════════════════════════════════════
    //  TAKE — бүх асуулт нэг хуудсанд, Prev/Next навигаци
    // ═══════════════════════════════════════════════════════════

    public function take(ExamSession $session)
    {
        if ($session->user_id !== Auth::id() && !Auth::user()->isAdmin()) abort(403);
        if ($session->status === 'completed') return redirect()->route('exams.results', $session);

        $session->load('exam');
        $isMock = $session->exam?->type === 'mock';

        if ($isMock && $session->expires_at && now()->greaterThan($session->expires_at)) {
            return $this->submit(new \Illuminate\Http\Request(), $session);
        }

        $questions = Question::with('answers')
            ->whereIn('id', $session->question_order)
            ->get()->keyBy('id');

        $orderedQuestions = collect($session->question_order)
            ->map(fn($id) => $questions->get($id))
            ->filter();

        $draftAnswers     = $session->draft_answers ?? [];
        $submittedAnswers = $session->responses()->pluck('selected_answer_id', 'question_id')->toArray();
        $savedAnswers     = array_replace($draftAnswers, array_map('strval', $submittedAnswers));

        $remaining = ($isMock && $session->expires_at)
            ? max(0, now()->diffInSeconds($session->expires_at, false))
            : null; // practice тест цаггүй

        return view('exams.take', compact(
            'session', 'orderedQuestions', 'savedAnswers',
            'draftAnswers', 'submittedAnswers', 'remaining'
        ));
    }

    public function answer(Request $request, ExamSession $session)
    {
        if ($session->user_id !== Auth::id() && !Auth::user()->isAdmin()) abort(403);
        if ($session->status === 'completed') return response()->json(['error' => 'done'], 400);

        $question      = Question::findOrFail((int) $request->question_id);
        $allAnswers    = Answer::where('question_id', $question->id)->get();
        $correctAnswer = $allAnswers->first(fn($a) => (bool) $a->is_correct);

        $isCorrect  = false;
        $selectedId = $request->selected_answer_id ? (int) $request->selected_answer_id : null;

        if ($selectedId) {
            $selected  = $allAnswers->first(fn($a) => (int) $a->id === $selectedId);
            $isCorrect = $selected ? (bool) $selected->is_correct : false;
        }

        try {
            ExamResponse::updateOrCreate(
                ['exam_session_id' => $session->id, 'question_id' => $question->id],
                [
                    'selected_answer_id' => $selectedId,
                    'is_correct'         => $isCorrect,
                    'time_spent_seconds' => (int)($request->time_spent_seconds ?? $request->time_spent ?? 0),
                ]
            );
        } catch (\Exception $e) {
            ExamResponse::updateOrCreate(
                ['exam_session_id' => $session->id, 'question_id' => $question->id],
                ['selected_answer_id' => $selectedId, 'is_correct' => $isCorrect]
            );
        }

        try {
            if ($question->topic_id) UserWeakTopic::recalculate(Auth::id(), $question->topic_id);
        } catch (\Exception $e) {}

        return response()->json([
            'is_correct' => $isCorrect,
            'correct_id' => $correctAnswer ? (int) $correctAnswer->id : null,
        ]);
    }

    public function submit(Request $request, ExamSession $session)
    {
        if ($session->user_id !== Auth::id() && !Auth::user()->isAdmin()) abort(403);
        if ($session->status === 'completed') return redirect()->route('exams.results', $session);

        // question_order-н бүх асуултыг боловсруулна
        // Хариулт эх сурвалж: 1) form answers[] 2) draft_answers (saveDraft)
        $formAnswers   = $request->input('answers', []); // form-оор ирсэн шууд хариулт
        $draft         = $session->draft_answers ?? [];
        $questionOrder = $session->question_order ?? [];

        // question_order-н бүх асуултыг давтана
        foreach ($questionOrder as $questionId) {
            $questionId = (int) $questionId;
            if ($questionId <= 0) continue;

            // Аль хэдийн ExamResponse үүссэн бол алгасах
            if ($session->responses()->where('question_id', $questionId)->exists()) continue;

            // Хариулт эх сурвалж: form > draft
            $answerId = null;
            $qIdStr   = (string)$questionId;
            if (isset($formAnswers[$qIdStr]) && $formAnswers[$qIdStr]) {
                $answerId = (int)$formAnswers[$qIdStr];
            } elseif (isset($draft[$qIdStr]) && $draft[$qIdStr]) {
                $answerId = (int)$draft[$qIdStr];
            }

            // Хариулт олдоогүй ч response үүсгэх (хариулаагүй гэж тэмдэглэх)
            $allAnswers = Answer::where('question_id', $questionId)->get();
            $isCorrect  = false;
            if ($answerId) {
                $selected  = $allAnswers->first(fn($a) => (int)$a->id === $answerId);
                $isCorrect = $selected ? (bool)$selected->is_correct : false;
            }

            try {
                ExamResponse::create([
                    'exam_session_id'    => $session->id,
                    'question_id'        => $questionId,
                    'selected_answer_id' => $answerId,
                    'is_correct'         => $isCorrect,
                ]);
            } catch (\Exception $e) {}

            try {
                $question = Question::find($questionId);
                if ($question && $question->topic_id) {
                    UserWeakTopic::recalculate(Auth::id(), (int)$question->topic_id);
                }
            } catch (\Exception $e) {}
        }

        $responses  = $session->responses()->with('question')->get();
        $correct    = $responses->where('is_correct', true)->count();
        $total      = count($session->question_order);
        $percentage = $total > 0 ? round($correct / $total * 100, 1) : 0;

        $session->update([
            'status'       => 'completed',
            'score'        => $correct,
            'percentage'   => $percentage,
            'completed_at' => now(),
            'time_taken'   => now()->diffInSeconds($session->started_at),
        ]);

        Auth::user()->addXp(config('eyesh.exam_complete_xp', 100), 'exam_complete', $session);
        return redirect()->route('exams.results', $session);
    }

    public function results(ExamSession $session)
    {
        if ($session->user_id !== Auth::id() && !Auth::user()->isAdmin()) abort(403);
        $session->load('responses.question.answers', 'exam.subject');
        $wrongByTopic = $session->responses
            ->where('is_correct', false)
            ->groupBy(fn($r) => $r->question->topic?->name_mn ?? 'Бусад');
        $aiAnalysis = null;
        return view('exams.results', compact('session', 'wrongByTopic', 'aiAnalysis'));
    }


    // ══════════════════════════════════════════════════════════════
    //  Subject detail — topics + асуулт тоо харуулах
    // ══════════════════════════════════════════════════════════════
    public function subjectDetail(Subject $subject)
    {
        $topics = Topic::where('subject_id', $subject->id)
            ->where('is_active', true)
            ->withCount(['questions as q_count' => fn($q) =>
                $q->where('source', 'practice')->where('is_active', true)
            ])
            ->orderBy('sort_order')
            ->get();

        $totalCount = Question::where('subject_id', $subject->id)
            ->where('source', 'practice')->where('is_active', true)->count();

        $user    = Auth::user();
        $canTake = $user->canTakeExam();

        return view('exams.subject', compact('subject', 'topics', 'totalCount', 'canTake'));
    }

    // ══════════════════════════════════════════════════════════════
    //  Topic questions — тухайн topic-ийн бүх асуулт харуулах
    // ══════════════════════════════════════════════════════════════
    public function topicQuestions(Topic $topic)
    {
        $topic->load('subject');

        $questions = Question::where('topic_id', $topic->id)
            ->where('source', 'practice')
            ->where('is_active', true)
            ->with('answers')
            ->orderBy('difficulty')
            ->orderBy('id')
            ->get();

        // Difficulty-оор бүлэглэх
        $grouped = $questions->groupBy('difficulty');

        $user    = Auth::user();
        $canTake = $user->canTakeExam();

        // Ижил хичээлийн бусад topic-ууд
        $otherTopics = Topic::where('subject_id', $topic->subject_id)
            ->where('id', '!=', $topic->id)
            ->where('is_active', true)
            ->withCount(['questions as q_count' => fn($q) =>
                $q->where('source', 'practice')->where('is_active', true)
            ])
            ->orderBy('sort_order')
            ->get();

        return view('exams.topic', compact('topic', 'questions', 'grouped', 'canTake', 'otherTopics'));
    }

    public function history()
    {
        $sessions = ExamSession::where('user_id', Auth::id())
            ->where('status', 'completed')
            ->with('exam.subject')
            ->latest()->paginate(15);
        return view('exams.history', compact('sessions'));
    }
}
