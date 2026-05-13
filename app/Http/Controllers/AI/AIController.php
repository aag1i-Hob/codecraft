<?php

namespace App\Http\Controllers\AI;

use App\Http\Controllers\Controller;
use App\Models\Answer;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\Question;
use App\Models\StudyPlan;
use App\Models\User;
use App\Models\UserWeakTopic;
use App\Services\AI\OpenAIService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AIController extends Controller
{
    public function __construct(private OpenAIService $ai) {}

    // ── Leaderboard ───────────────────────────────────────────
    public function leaderboard(Request $request)
    {
        $period        = $request->period ?? 'weekly';
        $defaultPeriod = $period;

        $query = User::where('role', 'student');

        if ($period === 'weekly') {
            $query->where('updated_at', '>=', now()->subDays(7));
        } elseif ($period === 'monthly') {
            $query->where('updated_at', '>=', now()->subDays(30));
        }

        $leaders = $query->orderByDesc('xp_points')->take(50)->get();
        $myRank  = $leaders->search(fn($u) => $u->id === Auth::id());
        $myRank  = $myRank !== false ? $myRank + 1 : null;

        return view('leaderboard.index', compact('leaders', 'myRank', 'defaultPeriod'));
    }

    // ── AI Explanation (DB кэш) ───────────────────────────────
    public function explainQuestion(Request $request, Question $question)
    {
        // DB кэш: ai_explanation аль хэдийн байвал дахин API дуудахгүй
        if ($question->ai_explanation) {
            return response()->json(['explanation' => $question->ai_explanation]);
        }

        try {
            $selected = $request->selected_answer_id
                ? Answer::find($request->selected_answer_id)
                : null;
            $correct = Answer::where('question_id', $question->id)
                ->where('is_correct', true)
                ->first();

            $prompt = "ЭЕШ асуулт:\n{$question->body}\n\n";
            if ($selected) $prompt .= "Сурагчийн сонгосон хариулт: {$selected->label}. {$selected->body}\n";
            if ($correct)  $prompt .= "Зөв хариулт: {$correct->label}. {$correct->body}\n";
            if ($question->explanation) $prompt .= "\nТайлбар: {$question->explanation}\n";
            $prompt .= "\nМонгол хэлээр алхам алхмаар тайлбарла. Яагаад тэр хариулт зөв болохыг ойлгомжтой тайлбарла.";

            $explanation = $this->ai->chat(
                [['role' => 'user', 'content' => $prompt]],
                'Та ЭЕШ-ын мэргэжилтэн AI туслагч. Монгол хэлээр тайлбарла.'
            );

            // DB-д хадгалах — дараагийн удаа API дуудахгүй
            $question->update(['ai_explanation' => $explanation]);

            return response()->json(['explanation' => $explanation]);
        } catch (\Exception $e) {
            return response()->json([
                'explanation' => $question->explanation ?? 'Тайлбар боломжгүй байна.',
            ]);
        }
    }

    // ── Weak Topic Analysis ───────────────────────────────────
    public function analyzeWeakTopics()
    {
        $weakTopics = UserWeakTopic::where('user_id', Auth::id())
            ->where('accuracy_rate', '<', 60)
            ->with('topic.subject')
            ->orderBy('accuracy_rate')
            ->take(5)
            ->get();

        if ($weakTopics->isEmpty()) {
            return response()->json([
                'success'  => true,
                'analysis' => ['analysis' => 'Сул сэдэв байхгүй байна. Маш сайн!', 'weekly_goal' => null],
            ]);
        }

        try {
            $list   = $weakTopics->map(fn($wt) => "{$wt->topic->name_mn}: {$wt->accuracy_rate}%")->join(', ');
            $prompt = "Суралцагчийн сул сэдвүүд: {$list}\nМонгол хэлээр богино, практик зөвлөгөө өг.";
            $result = $this->ai->chat([['role' => 'user', 'content' => $prompt]], 'Та ЭЕШ мэргэжилтэн.');
            return response()->json([
                'success'  => true,
                'analysis' => ['analysis' => $result, 'weekly_goal' => 'Долоо хоногт 3 удаа дасгал хийх'],
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    // ── Study Plan ────────────────────────────────────────────
    public function studyPlan()
    {
        $plans = StudyPlan::where('user_id', Auth::id())->latest()->get();
        return view('ai.study-plan', compact('plans'));
    }

    public function generateStudyPlan(Request $request)
    {
        $request->validate([
            'exam_date'     => 'required|date|after:today',
            'focus_areas'   => 'nullable|string|max:500',
            'hours_per_day' => 'required|integer|min:1|max:12',
        ]);

        $user       = Auth::user();
        $daysLeft   = (int) now()->diffInDays($request->exam_date);
        $weakTopics = UserWeakTopic::where('user_id', $user->id)
            ->where('accuracy_rate', '<', 60)
            ->with('topic')
            ->orderBy('accuracy_rate')
            ->take(5)
            ->get();

        $weakList = $weakTopics->map(fn($wt) => "{$wt->topic->name_mn}: {$wt->accuracy_rate}%")->join(', ');

        $prompt = "ЭЕШ шалгалтанд {$daysLeft} хоног үлдсэн. Өдөрт {$request->hours_per_day} цаг суралцана. "
            . ($weakList ? "Сул сэдвүүд: {$weakList}. " : '')
            . ($request->focus_areas ? "Анхаарах хэсгүүд: {$request->focus_areas}. " : '')
            . "7 хоногийн дэлгэрэнгүй сургалтын төлөвлөгөө гарга. Монгол хэлээр.";

        try {
            $planText = $this->ai->chat(
                [['role' => 'user', 'content' => $prompt]],
                'Та ЭЕШ мэргэжилтэн сургалтын зөвлөх.'
            );

            // DB schema: title, ai_analysis, plan_data (JSON), start_date, end_date, is_active
            $plan = StudyPlan::create([
                'user_id'     => $user->id,
                'title'       => now()->format('Y.m.d') . ' — ' . $daysLeft . ' өдрийн төлөвлөгөө',
                'ai_analysis' => $planText,
                'plan_data'   => ['content' => $planText, 'hours_per_day' => $request->hours_per_day, 'days' => []],
                'start_date'  => now()->toDateString(),
                'end_date'    => $request->exam_date,
                'is_active'   => true,
            ]);

            return response()->json([
                'success' => true,
                'plan'    => ['content' => $planText, 'title' => $plan->title],
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function markPlanDayComplete(Request $request, StudyPlan $plan)
    {
        abort_unless($plan->user_id === Auth::id(), 403);
        $plan->increment('completed_days');
        return response()->json(['success' => true, 'completed_days' => $plan->fresh()->completed_days]);
    }

    // ── Question Generator ────────────────────────────────────
    public function questionGeneratorPage()
    {
        $subjects = \App\Models\Subject::with('topics')->orderBy('name_mn')->get();
        return view('ai.question-generator', compact('subjects'));
    }

    public function generateQuestions(Request $request)
    {
        $request->validate([
            'subject'    => 'required|string|max:100',
            'topic'      => 'required|string|max:200',
            'difficulty' => 'required|in:easy,medium,hard',
            'count'      => 'required|integer|min:1|max:10',
        ]);

        $prompt = "ЭЕШ шалгалтын хэлбэрт {$request->subject} хичээлийн {$request->topic} сэдвээр "
            . "{$request->count} ширхэг {$request->difficulty} түвшний дөрвөн сонголттой асуулт гарга. "
            . "JSON массив хэлбэрээр: [{\"question\":\"...\",\"options\":[\"A)...\",\"B)...\",\"C)...\",\"D)...\"],\"answer\":\"A\",\"explanation\":\"...\"}]. "
            . "Зөвхөн JSON, өөр юм бичихгүй.";

        try {
            $raw     = $this->ai->chat([['role' => 'user', 'content' => $prompt]], 'Та ЭЕШ мэргэжилтэн.');
            $cleaned = preg_replace('/```json|```/', '', $raw);
            $questions = json_decode(trim($cleaned), true);

            if (!is_array($questions)) {
                throw new \Exception('Invalid JSON response');
            }

            return response()->json(['success' => true, 'questions' => $questions]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Асуулт үүсгэхэд алдаа гарлаа.'], 500);
        }
    }

    // ── Image Solver ──────────────────────────────────────────
    public function imageSolverPage()
    {
        $ocrAvailable = false; // OpenAI Vision ашиглана, Tesseract OCR шаардахгүй
        return view('ai.image-solver', compact('ocrAvailable'));
    }

    public function solveProblemImage(Request $request)
    {
        $request->validate(['image' => 'required|image|max:5120']);

        $path    = $request->file('image')->store('ocr_temp', 'local');
        $fullPath = storage_path('app/' . $path);

        try {
            $imageData = base64_encode(file_get_contents($fullPath));
            $mimeType  = $request->file('image')->getMimeType();

            $result = $this->ai->solveImage($imageData, $mimeType);

            return response()->json(['success' => true, 'solution' => $result]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        } finally {
            @unlink($fullPath);
        }
    }

    // ── AI Chat ───────────────────────────────────────────────
    public function chatPage(Request $request)
    {
        $userId   = Auth::id();
        $sessions = ChatSession::where('user_id', $userId)
            ->withCount('messages')
            ->orderByDesc('last_message_at')
            ->get();

        // Load a specific session or the latest one
        $sessionId      = $request->query('session');
        $activeSession  = null;
        $sessionMessages = [];

        if ($sessionId) {
            $activeSession = ChatSession::where('user_id', $userId)
                ->where('id', $sessionId)
                ->with('messages')
                ->first();
            if ($activeSession) {
                $sessionMessages = $activeSession->messages;
            }
        }

        return view('ai.chat', compact('sessions', 'activeSession', 'sessionMessages'));
    }

    public function chatNewSession()
    {
        $session = ChatSession::create([
            'user_id'         => Auth::id(),
            'title'           => 'Шинэ чат',
            'last_message_at' => now(),
        ]);
        return response()->json(['success' => true, 'session_id' => $session->id]);
    }

    public function chatDeleteSession(ChatSession $session)
    {
        abort_unless($session->user_id === Auth::id(), 403);
        $session->delete();
        return response()->json(['success' => true]);
    }

    public function chatSession(ChatSession $session)
    {
        abort_unless($session->user_id === Auth::id(), 403);
        $messages = $session->messages()->get(['role', 'content', 'created_at']);
        return response()->json([
            'success'  => true,
            'session'  => ['id' => $session->id, 'title' => $session->title],
            'messages' => $messages,
        ]);
    }

    public function chat(Request $request)
    {
        $request->validate([
            'message'    => 'required|string|max:2000',
            'session_id' => 'nullable|integer',
        ]);

        $userId = Auth::id();

        // Get or create session
        $session = null;
        if ($request->session_id) {
            $session = ChatSession::where('id', $request->session_id)
                ->where('user_id', $userId)
                ->first();
        }
        if (!$session) {
            $session = ChatSession::create([
                'user_id'         => $userId,
                'title'           => 'Шинэ чат',
                'last_message_at' => now(),
            ]);
        }

        // Build history from DB (last 10 messages)
        $dbMessages = $session->messages()
            ->orderByDesc('created_at')
            ->take(10)
            ->get()
            ->reverse()
            ->values();

        $history = $dbMessages
            ->map(fn($m) => ['role' => $m->role, 'content' => $m->content])
            ->push(['role' => 'user', 'content' => $request->message])
            ->toArray();

        try {
            $response = $this->ai->chatWithHistory(
                $history,
                'Та ЭЕШ бэлтгэх платформын AI туслагч. Монгол хэлээр, товч бөгөөд тодорхой хариулна.'
            );

            // Save user message
            ChatMessage::create([
                'chat_session_id' => $session->id,
                'role'            => 'user',
                'content'         => $request->message,
            ]);

            // Save assistant response
            ChatMessage::create([
                'chat_session_id' => $session->id,
                'role'            => 'assistant',
                'content'         => $response,
            ]);

            // Update session title from first user message
            if ($session->title === 'Шинэ чат' || $session->messages()->count() <= 2) {
                $title = mb_substr($request->message, 0, 50);
                if (mb_strlen($request->message) > 50) $title .= '...';
                $session->update(['title' => $title, 'last_message_at' => now()]);
            } else {
                $session->update(['last_message_at' => now()]);
            }

            return response()->json([
                'success'    => true,
                'response'   => $response,
                'session_id' => $session->id,
                'title'      => $session->title,
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
