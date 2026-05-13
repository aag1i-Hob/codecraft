<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Answer;
use App\Models\Exam;
use App\Models\ExamSession;
use App\Models\Question;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use App\Models\UserWeakTopic;
use App\Services\AI\OpenAIService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TeacherController extends Controller
{
    // ── Dashboard ─────────────────────────────────────────────
    public function dashboard()
    {
        // Зөвхөн энэ багшийн ангийн accepted сурагчид
        $myClassroomIds = \App\Models\Classroom::where('teacher_id', Auth::id())->pluck('id');
        // status баган migration ажиллаагүй байж болзошгүй тул try/catch
        try {
            $myStudentIds = DB::table('classroom_students')
                ->whereIn('classroom_id', $myClassroomIds)
                ->where('status', 'accepted')
                ->pluck('user_id');
        } catch (\Exception $e) {
            $myStudentIds = DB::table('classroom_students')
                ->whereIn('classroom_id', $myClassroomIds)
                ->pluck('user_id');
        }

        $stats = [
            'total_students' => $myStudentIds->count(),
            'active_today'   => User::whereIn('id', $myStudentIds)
                ->whereHas('examSessions', fn($q) => $q->whereDate('created_at', today()))
                ->count(),
            'exams_today'    => ExamSession::whereIn('user_id', $myStudentIds)
                ->whereDate('created_at', today())
                ->where('status', 'completed')->count(),
            'avg_score'      => round(ExamSession::whereIn('user_id', $myStudentIds)
                ->where('status', 'completed')->avg('percentage') ?? 0, 1),
            'classroom_count'=> $myClassroomIds->count(),
            'pending_count'  => DB::table('classroom_students')
                ->whereIn('classroom_id', $myClassroomIds)
                ->where('status', 'pending')->count(),
        ];

        $activityTrend = ExamSession::whereIn('user_id', $myStudentIds)
            ->where('status', 'completed')
            ->where('created_at', '>=', now()->subDays(7))
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count, AVG(percentage) as avg_score')
            ->groupBy('date')->orderBy('date')->get();

        $topWeakTopics = UserWeakTopic::with('topic.subject')
            ->whereIn('user_id', $myStudentIds)
            ->select('topic_id', DB::raw('AVG(accuracy_rate) as avg_accuracy'), DB::raw('COUNT(*) as student_count'))
            ->where('accuracy_rate', '<', 60)
            ->groupBy('topic_id')->orderBy('avg_accuracy')->take(6)->get();

        $classrooms = \App\Models\Classroom::where('teacher_id', Auth::id())
            ->withCount('students')->latest()->take(5)->get();

        $recentActivity = ExamSession::whereIn('user_id', $myStudentIds)
            ->with('user','exam.subject')
            ->where('status', 'completed')
            ->latest()->take(8)->get();

        return view('teacher.dashboard', compact('stats','activityTrend','topWeakTopics','classrooms','recentActivity'));
    }

    // ── Student list ──────────────────────────────────────────
    public function students(Request $request)
    {
        // Get only students who belong to this teacher's classrooms
        $teacherClassroomIds = \App\Models\Classroom::where('teacher_id', Auth::id())->pluck('id');

        $students = User::where('role', 'student')
            ->whereHas('classrooms', fn($q) => $q->whereIn('classrooms.id', $teacherClassroomIds))
            ->when($request->q, fn($q) => $q->where('name', 'like', "%{$request->q}%")
                ->orWhere('email', 'like', "%{$request->q}%"))
            ->when($request->grade, fn($q) => $q->where('grade', $request->grade))
            ->withCount(['examSessions as completed_exams' => fn($q) => $q->where('status', 'completed')])
            ->withAvg(['examSessions as avg_score' => fn($q) => $q->where('status', 'completed')], 'percentage')
            ->orderByDesc('xp_points')
            ->paginate(25);

        return view('teacher.students', compact('students'));
    }

    // ── Single student detail ─────────────────────────────────
    public function showStudent(User $user)
    {
        abort_unless($user->role === 'student', 404);

        $recentSessions = $user->examSessions()
            ->with('exam.subject')->where('status', 'completed')
            ->latest()->take(10)->get();

        $weakTopics = UserWeakTopic::where('user_id', $user->id)
            ->with('topic.subject')->orderBy('accuracy_rate')->take(10)->get();

        $subjectStats = ExamSession::where('user_id', $user->id)
            ->where('status', 'completed')
            ->join('exams', 'exam_sessions.exam_id', '=', 'exams.id')
            ->join('subjects', 'exams.subject_id', '=', 'subjects.id')
            ->select('subjects.name_mn', DB::raw('AVG(exam_sessions.percentage) as avg_score'), DB::raw('COUNT(*) as total'))
            ->groupBy('subjects.id', 'subjects.name_mn')->get();

        return view('teacher.student-detail', compact('user', 'recentSessions', 'weakTopics', 'subjectStats'));
    }

    // ── Subject analytics ─────────────────────────────────────
    public function subjectAnalytics()
    {
        $subjects = Subject::withCount(['exams as exam_count'])->get()
            ->map(function ($subject) {
                $subject->avg_score = round(
                    ExamSession::where('status', 'completed')
                        ->whereHas('exam', fn($q) => $q->where('subject_id', $subject->id))
                        ->avg('percentage') ?? 0, 1
                );
                return $subject;
            });

        return view('teacher.subject-analytics', compact('subjects'));
    }

    // ══════════════════════════════════════════════════════════
    // QUESTION MANAGEMENT (багш өөрийн асуулт нэмэх)
    // ══════════════════════════════════════════════════════════

    public function questions(Request $request)
    {
        $questions = Question::with('subject', 'topic')
            ->where('created_by', Auth::id())
            ->when($request->subject_id, fn($q) => $q->where('subject_id', $request->subject_id))
            ->when($request->q, fn($q) => $q->where('body', 'like', "%{$request->q}%"))
            ->latest()->paginate(20);

        $subjects = Subject::orderBy('name_mn')->get();

        return view('teacher.questions.index', compact('questions', 'subjects'));
    }

    public function createQuestion()
    {
        $subjects = Subject::with('topics')->orderBy('name_mn')->get();
        return view('teacher.questions.create', compact('subjects'));
    }

    public function storeQuestion(Request $request)
    {
        $request->validate([
            'body'        => 'required|string|min:5',
            'subject_id'  => 'required|exists:subjects,id',
            'topic_id'    => 'nullable|exists:topics,id',
            'difficulty'  => 'required|in:easy,medium,hard',
            'explanation' => 'nullable|string',
            'answers'     => 'required|array|min:2|max:6',
            'answers.*.body'       => 'required|string',
            'answers.*.label'      => 'required|string|max:5',
            'answers.*.is_correct' => 'nullable',
        ]);

        if (!collect($request->answers)->contains(fn($a) => !empty($a['is_correct']))) {
            return back()->withErrors(['answers' => 'Дор хаяж нэг зөв хариулт заавал байна.'])->withInput();
        }

        $question = Question::create([
            'body'        => $request->body,
            'subject_id'  => $request->subject_id,
            'topic_id'    => $request->topic_id,
            'difficulty'  => $request->difficulty,
            'explanation' => $request->explanation,
            'is_active'   => true,
            'created_by'  => Auth::id(),
        ]);

        foreach ($request->answers as $ans) {
            $question->answers()->create([
                'label'      => $ans['label'],
                'body'       => $ans['body'],
                'is_correct' => !empty($ans['is_correct']),
            ]);
        }

        return redirect()->route('teacher.questions')->with('success', 'Асуулт нэмэгдлээ!');
    }

    public function editQuestion(Question $question)
    {
        abort_unless($question->created_by === Auth::id() || Auth::user()->isAdmin(), 403);
        $subjects = Subject::with('topics')->orderBy('name_mn')->get();
        $question->load('answers');
        return view('teacher.questions.edit', compact('question', 'subjects'));
    }

    public function updateQuestion(Request $request, Question $question)
    {
        abort_unless($question->created_by === Auth::id() || Auth::user()->isAdmin(), 403);

        $request->validate([
            'body'        => 'required|string|min:5',
            'subject_id'  => 'required|exists:subjects,id',
            'difficulty'  => 'required|in:easy,medium,hard',
            'answers'     => 'required|array|min:2',
            'answers.*.body'       => 'required|string',
            'answers.*.label'      => 'required|string|max:5',
            'answers.*.is_correct' => 'nullable',
        ]);

        $question->update([
            'body'        => $request->body,
            'subject_id'  => $request->subject_id,
            'topic_id'    => $request->topic_id,
            'difficulty'  => $request->difficulty,
            'explanation' => $request->explanation,
        ]);

        $question->answers()->delete();
        foreach ($request->answers as $ans) {
            $question->answers()->create([
                'label'      => $ans['label'],
                'body'       => $ans['body'],
                'is_correct' => !empty($ans['is_correct']),
            ]);
        }

        return redirect()->route('teacher.questions')->with('success', 'Асуулт шинэчлэгдлээ!');
    }

    public function destroyQuestion(Question $question)
    {
        abort_unless($question->created_by === Auth::id() || Auth::user()->isAdmin(), 403);
        $question->answers()->delete();
        $question->delete();
        return back()->with('success', 'Асуулт устгагдлаа.');
    }

    // ══════════════════════════════════════════════════════════
    // EXAM MANAGEMENT (багш өөрийн шалгалт үүсгэх)
    // ══════════════════════════════════════════════════════════

    public function exams(Request $request)
    {
        $exams = Exam::with('subject','classroom')
            ->where('created_by', Auth::id())
            ->when($request->subject_id, fn($q) => $q->where('subject_id', $request->subject_id))
            ->when($request->classroom_id, fn($q) => $q->where('classroom_id', $request->classroom_id))
            ->latest()->paginate(15);

        $subjects = Subject::orderBy('name_mn')->get();
        $myQuestionCount = Question::where('created_by', Auth::id())->count();

        return view('teacher.exams.index', compact('exams', 'subjects', 'myQuestionCount'));
    }

    public function createExam()
    {
        $subjects    = Subject::with('topics')->orderBy('name_mn')->get();
        $myQuestions = Question::with('subject', 'topic')
            ->where('created_by', Auth::id())
            ->where('is_active', true)
            ->get();
        $classrooms = \App\Models\Classroom::where('teacher_id', Auth::id())
            ->where('is_active', true)
            ->get();
        // accepted тоог тус тусад нь тооцох
        $classrooms->each(function($cl) {
            $cl->accepted_count = $cl->students()->wherePivot('status','accepted')->count();
        });

        return view('teacher.exams.create', compact('subjects', 'myQuestions', 'classrooms'));
    }

    public function storeExam(Request $request)
    {
        $request->validate([
            'title_mn'         => 'required|string|max:200',
            'subject_id'       => 'nullable|exists:subjects,id',
            'duration_minutes' => 'required|integer|min:5|max:300',
            'passing_score'    => 'required|integer|min:0|max:100',
            'question_ids'     => 'required|array|min:1',
            'question_ids.*'   => 'exists:questions,id',
        ]);

        $classroom = null;
        if ($request->classroom_id) {
            $classroom = \App\Models\Classroom::where('id', $request->classroom_id)
                ->where('teacher_id', Auth::id())->first();
        }

        $exam = Exam::create([
            'title'             => $request->title_mn,
            'title_mn'          => $request->title_mn,
            'description'       => $request->description,
            'subject_id'        => $request->subject_id,
            'classroom_id'      => $classroom?->id,
            'created_by'        => Auth::id(),
            'type'              => 'practice',
            'duration_minutes'  => $request->duration_minutes,
            'total_questions'   => count($request->question_ids),
            'passing_score'     => $request->passing_score,
            'is_random'         => (bool) $request->is_random,
            'show_answers_after'=> true,
            'is_active'         => true,
            'is_free'           => true,
        ]);

        foreach ($request->question_ids as $i => $qId) {
            $exam->questions()->attach($qId, ['order' => $i + 1]);
        }

        // Ангийн сурагчдад notification явуулах
        if ($classroom) {
            $studentIds = $classroom->students()->wherePivot('status','accepted')->pluck('users.id');
            foreach ($studentIds as $sid) {
                \Illuminate\Support\Facades\DB::table('notifications')->insert([
                    'id'              => \Illuminate\Support\Str::uuid(),
                    'type'            => 'classroom_exam',
                    'notifiable_type' => 'App\\Models\\User',
                    'notifiable_id'   => $sid,
                    'data'            => json_encode([
                        'exam_id'        => $exam->id,
                        'exam_title'     => $exam->title_mn,
                        'classroom_name' => $classroom->name,
                        'teacher_name'   => Auth::user()->name,
                        'message'        => '"'.$classroom->name.'" ангид шинэ шалгалт нэмэгдлээ: '.$exam->title_mn,
                    ]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        return redirect()->route('teacher.exams')->with('success', 'Шалгалт үүслээ!' . ($classroom ? ' "'.$classroom->name.'" ангийн '.$classroom->accepted_count.' сурагчид мэдэгдэл явуулагдлаа.' : ''));
    }

    // ══════════════════════════════════════════════════════════
    // AI-POWERED ANALYTICS (premium багш л ашиглана)
    // ══════════════════════════════════════════════════════════

    public function aiStudentReport(User $user)
    {
        abort_unless(Auth::user()->isPremium(), 403, 'Premium эрх шаардана.');
        abort_unless($user->role === 'student', 404);

        $weakTopics = UserWeakTopic::where('user_id', $user->id)
            ->with('topic.subject')->where('accuracy_rate', '<', 60)
            ->orderBy('accuracy_rate')->take(8)->get();

        $avgScore = ExamSession::where('user_id', $user->id)
            ->where('status', 'completed')->avg('percentage') ?? 0;

        try {
            $ai = app(OpenAIService::class);
            $weakList = $weakTopics->map(fn($wt) => "{$wt->topic->name_mn}: {$wt->accuracy_rate}%")->join(', ');
            $prompt = "Сурагч {$user->name}-ийн дундаж оноо: " . round($avgScore) . "%. "
                . ($weakList ? "Сул сэдвүүд: {$weakList}. " : '')
                . "Багш рүү чиглэсэн богино тайлан бич. Монгол хэлээр.";
            $report = $ai->chat([['role' => 'user', 'content' => $prompt]], 'Та боловсролын аналитикийн мэргэжилтэн.');
        } catch (\Exception $e) {
            $report = 'AI тайлан үүсгэхэд алдаа гарлаа.';
        }

        return response()->json(['success' => true, 'report' => $report]);
    }

    public function aiGenerateExamQuestions(Request $request)
    {
        abort_unless(Auth::user()->isPremium(), 403, 'Premium эрх шаардана.');

        $request->validate([
            'subject'    => 'required|string',
            'topic'      => 'required|string',
            'count'      => 'required|integer|min:1|max:10',
            'difficulty' => 'required|in:easy,medium,hard',
        ]);

        try {
            $ai = app(OpenAIService::class);
            $diffLabel = ['easy' => 'хялбар', 'medium' => 'дунд', 'hard' => 'хэцүү'][$request->difficulty];
            $prompt = "{$request->subject} хичээлийн {$request->topic} сэдвээр {$request->count} ширхэг {$diffLabel} түвшний "
                . "дөрвөн сонголттой ЭЕШ-ийн хэлбэрт асуулт гарга. "
                . 'JSON массив хэлбэрээр буцаа. Заавал нэг хариулт дээр is_correct:true байх ёстой: '
                . '[{"body":"асуулт","answers":[{"label":"A","body":"...","is_correct":false},{"label":"B","body":"...","is_correct":true},{"label":"C","body":"...","is_correct":false},{"label":"D","body":"...","is_correct":false},{"label":"E","body":"...","is_correct":false}]}]. '
                . 'Зөвхөн JSON өгнө, тайлбар хэрэггүй.';
            $raw = $ai->chat([['role' => 'user', 'content' => $prompt]], 'Та ЭЕШ мэргэжилтэн.');
            $cleaned = preg_replace('/```json|```/', '', $raw);
            $questions = json_decode(trim($cleaned), true);

            if (!is_array($questions)) throw new \Exception('Invalid JSON');

            return response()->json(['success' => true, 'questions' => $questions]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'AI асуулт үүсгэхэд алдаа гарлаа.'], 500);
        }
    }

    // ── AI Question Generator Page ──────────────────────────
    public function aiQuestionGeneratorPage()
    {
        $subjects = \App\Models\Subject::with('topics')->orderBy('name_mn')->get();
        return view('teacher.ai.question-generator', compact('subjects'));
    }

    public function aiGenerateQuestions(Request $request)
    {
        $request->validate([
            'subject'    => 'required|string',
            'difficulty' => 'required|in:easy,medium,hard',
            'topics'     => 'required|array|min:1',
        ]);

        $diffLabel = ['easy'=>'хялбар','medium'=>'дундаж','hard'=>'хэцүү'];
        $allQuestions = [];

        try {
            $ai = app(\App\Services\AI\OpenAIService::class);

            foreach ($request->topics as $topicItem) {
                $topicName = $topicItem['name'];
                $count     = (int) $topicItem['count'];

                $prompt = "ЭЕШ шалгалтын хэлбэрт {$request->subject} хичээлийн \"{$topicName}\" сэдвээр "
                    . "{$count} ширхэг {$diffLabel[$request->difficulty]} түвшний дөрвөн сонголттой асуулт гарга. "
                    . 'JSON массив: [{"question":"...","options":["A) ...","B) ...","C) ...","D) ...","E) ..."],"answer":"A","explanation":"...","topic":"'.$topicName.'"}]. '
                    . "Зөвхөн JSON массив, өөр юм бичихгүй.";

                $raw     = $ai->chat([['role'=>'user','content'=>$prompt]], 'Та ЭЕШ мэргэжилтэн асуулт зохиогч.');
                $cleaned = trim(preg_replace('/```json|```/i', '', $raw));
                // JSON array эхлэх [ хүртэл хасах
                $start = strpos($cleaned, '[');
                $end   = strrpos($cleaned, ']');
                if ($start !== false && $end !== false) {
                    $cleaned = substr($cleaned, $start, $end - $start + 1);
                }
                $questions = json_decode($cleaned, true);
                if (is_array($questions)) {
                    $allQuestions = array_merge($allQuestions, $questions);
                }
            }

            if (empty($allQuestions)) {
                return response()->json(['success'=>false,'message'=>'Асуулт үүсгэж чадсангүй. Дахин оролдоно уу.']);
            }

            return response()->json(['success'=>true,'questions'=>$allQuestions]);
        } catch (\Exception $e) {
            return response()->json(['success'=>false,'message'=>'Алдаа: '.$e->getMessage()]);
        }
    }

    public function aiSaveQuestions(Request $request)
    {
        $request->validate(['questions'=>'required|array']);

        $subject    = \App\Models\Subject::where('name_mn', $request->subject_name)
            ->orWhere('name', $request->subject_name)->first();
        $difficulty = $request->difficulty ?? 'medium';
        $saved      = 0;
        $labelMap   = ['A'=>0,'B'=>1,'C'=>2,'D'=>3];

        foreach ($request->questions as $q) {
            $opts       = $q['options'] ?? [];
            $correctIdx = $labelMap[strtoupper(trim($q['answer'] ?? 'A'))[0] ?? 'A'] ?? 0;

            $question = \App\Models\Question::create([
                'body'        => $q['question'],
                'explanation' => $q['explanation'] ?? null,
                'subject_id'  => $subject?->id,
                'difficulty'  => $difficulty,
                'type'        => 'mcq',
                'is_active'   => true,
                'created_by'  => Auth::id(),
            ]);

            foreach ($opts as $i => $opt) {
                \App\Models\Answer::create([
                    'question_id' => $question->id,
                    'label'       => chr(65 + $i),
                    'body'        => preg_replace('/^[A-Da-d][.)]\s*/', '', $opt),
                    'is_correct'  => ($i === $correctIdx),
                ]);
            }
            $saved++;
        }

        return response()->json(['success'=>true,'saved'=>$saved,'message'=>$saved.' асуулт асуултын санд нэмэгдлээ!']);
    }

    // ── AI Тайлан хуудас ─────────────────────────────────────
    public function aiReportPage()
    {
        $classrooms = \App\Models\Classroom::where('teacher_id', Auth::id())
            ->where('is_active', true)->get();
        return view('teacher.ai.report', compact('classrooms'));
    }

    public function aiClassroomReport(Request $request)
    {
        $request->validate(['classroom_id'=>'required|exists:classrooms,id']);

        $classroom = \App\Models\Classroom::where('id', $request->classroom_id)
            ->where('teacher_id', Auth::id())->firstOrFail();

        // status баган байхгүй үед (migration ажиллаагүй) бүх сурагчдыг авах
        try {
            $studentIds = $classroom->students()->wherePivot('status','accepted')->pluck('users.id');
        } catch (\Exception $e) {
            $studentIds = $classroom->students()->pluck('users.id');
        }

        if ($studentIds->isEmpty()) {
            return response()->json(['success'=>false,'message'=>'Ангид сурагч байхгүй байна. Эхлээд сурагчид урьж, нэгдэхийг хүлээнэ үү.']);
        }

        $avgScore   = round(ExamSession::whereIn('user_id',$studentIds)->where('status','completed')->avg('percentage') ?? 0, 1);
        $totalExams = ExamSession::whereIn('user_id',$studentIds)->where('status','completed')->count();

        $subjectStats = ExamSession::whereIn('user_id',$studentIds)
            ->where('status','completed')
            ->join('exams','exam_sessions.exam_id','=','exams.id')
            ->join('subjects','exams.subject_id','=','subjects.id')
            ->select('subjects.name_mn', DB::raw('AVG(exam_sessions.percentage) as avg_score'), DB::raw('COUNT(*) as total'))
            ->groupBy('subjects.id','subjects.name_mn')
            ->orderBy('avg_score')->get();

        $weakTopics = UserWeakTopic::whereIn('user_id',$studentIds)
            ->with('topic.subject')
            ->select('topic_id', DB::raw('AVG(accuracy_rate) as avg_accuracy'), DB::raw('COUNT(*) as student_count'))
            ->where('accuracy_rate','<',60)
            ->groupBy('topic_id')->orderBy('avg_accuracy')->take(8)->get();

        $students = $classroom->students()->wherePivot('status','accepted')
            ->withAvg(['examSessions as avg_score' => fn($q)=>$q->where('status','completed')],'percentage')
            ->withCount(['examSessions as exams_count' => fn($q)=>$q->where('status','completed')])
            ->orderByDesc('xp_points')->get();

        $weakList   = $weakTopics->map(fn($w)=>($w->topic->name_mn??'').' ('.round($w->avg_accuracy).'%)')->join(', ');
        $subjectList= $subjectStats->map(fn($s)=>$s->name_mn.' '.round($s->avg_score).'%')->join(', ');
        $prompt     = "\"{$classroom->name}\" ангийн {$studentIds->count()} сурагч. "
            . "Дундаж оноо: {$avgScore}%. Нийт {$totalExams} шалгалт. "
            . ($subjectList ? "Хичээл: {$subjectList}. " : '')
            . ($weakList ? "Сул сэдэв: {$weakList}. " : '')
            . "Товч тайлан болон 3-5 зөвлөгөө Монгол хэлээр бич.";

        try {
            $ai       = app(\App\Services\AI\OpenAIService::class);
            $aiAdvice = $ai->chat([['role'=>'user','content'=>$prompt]], 'Та боловсролын мэргэжилтэн.');
        } catch (\Exception $e) {
            $aiAdvice = 'AI зөвлөгөө авахад алдаа: '.$e->getMessage();
        }

        return response()->json([
            'success'       => true,
            'classroom'     => $classroom->name,
            'avg_score'     => $avgScore,
            'total_exams'   => $totalExams,
            'student_count' => $studentIds->count(),
            'subject_stats' => $subjectStats,
            'weak_topics'   => $weakTopics->map(fn($w)=>[
                'name'          => $w->topic->name_mn ?? '—',
                'subject'       => $w->topic->subject->name_mn ?? '',
                'avg_accuracy'  => round($w->avg_accuracy),
                'student_count' => $w->student_count,
            ]),
            'students'      => $students->map(fn($s)=>[
                'name'      => $s->name,
                'avg_score' => round($s->avg_score ?? 0),
                'exams'     => $s->exams_count ?? 0,
            ]),
            'ai_advice'     => $aiAdvice,
        ]);
    }

    // ═══════════════════════════════════════════════════════════
    //  CSV IMPORT — Багшийн асуулт импортлох
    // ═══════════════════════════════════════════════════════════

    public function importQuestions()
    {
        return view('teacher.questions.import');
    }

    public function processImport(Request $request)
    {
        $request->validate([
            'file'   => 'required|mimes:csv,txt|max:20480',
            'source' => 'required|in:eyesh_archive,practice',
        ]);

        $source   = $request->source;
        $handle   = fopen($request->file('file')->getPathname(), 'r');
        $headers  = fgetcsv($handle); // header мөрийг алгасах
        $imported = 0;
        $errors   = [];
        $rowNum   = 1;

        DB::beginTransaction();
        try {
            while (($row = fgetcsv($handle)) !== false) {
                $rowNum++;
                if (count($row) < 8) {
                    $errors[] = "{$rowNum}-р мөр: Багана дутуу (" . count($row) . "/8)";
                    continue;
                }

                [$subjectName, $topicName, $body, $ansA, $ansB, $ansC, $ansD, $ansE] = array_pad($row, 8, '');
                $correct = $row[8] ?? '';
                $explanation = $row[9] ?? null;
                $difficulty  = isset($row[10]) && in_array(trim($row[10]), ['easy', 'medium', 'hard'])
                    ? trim($row[10]) : 'medium';
                $year        = isset($row[11]) && is_numeric(trim($row[11]))
                    ? (int) trim($row[11]) : null;

                if ($source === 'eyesh_archive' && !$year) {
                    $errors[] = "{$rowNum}-р мөр: ЭЕШ архивд жил (11-р багана) заавал байна";
                    continue;
                }

                $subject = Subject::where('name_mn', trim($subjectName))
                    ->orWhere('name', trim($subjectName))->first();

                if (!$subject) {
                    $errors[] = "{$rowNum}-р мөр: \"" . trim($subjectName) . "\" хичээл олдсонгүй";
                    continue;
                }

                $topic = null;
                if (!empty(trim($topicName))) {
                    $topicName = trim($topicName);
                    $topic = Topic::firstOrCreate(
                        ['subject_id' => $subject->id, 'name_mn' => $topicName],
                        [
                            'name' => $topicName,
                            'slug' => \Illuminate\Support\Str::slug($topicName) ?: 'topic-' . \Illuminate\Support\Str::random(6),
                        ]
                    );
                }

                $question = Question::create([
                    'subject_id'  => $subject->id,
                    'topic_id'    => $topic?->id,
                    'source'      => $source,
                    'year'        => $year,
                    'body'        => trim($body),
                    'difficulty'  => $difficulty,
                    'explanation' => trim($explanation ?? ''),
                    'is_active'   => true,
                    'created_by'  => auth()->id(),
                ]);

                $labels       = ['A', 'B', 'C', 'D', 'E'];
                $answers      = [trim($ansA), trim($ansB), trim($ansC), trim($ansD), trim($ansE)];
                $correctLabel = strtoupper(trim($correct));

                foreach ($answers as $j => $ansBody) {
                    if (empty($ansBody)) continue;
                    Answer::create([
                        'question_id' => $question->id,
                        'label'       => $labels[$j],
                        'body'        => $ansBody,
                        'is_correct'  => $labels[$j] === $correctLabel,
                    ]);
                }
                $imported++;
            }
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Импорт алдаа гарлаа: ' . $e->getMessage());
        } finally {
            fclose($handle);
        }

        $msg = "{$imported} асуулт ({$source}) амжилттай импортлогдлоо.";
        if ($errors) $msg .= ' ' . count($errors) . ' мөрт алдаа гарлаа.';
        session(['import_errors' => $errors]);

        return redirect()->route('teacher.questions')->with('success', $msg);
    }

    public function downloadTemplate()
    {
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template.csv"',
        ];
        $callback = function () {
            $f = fopen('php://output', 'w');
            fprintf($f, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($f, ['хичээл', 'сэдэв', 'асуулт', 'A', 'B', 'C', 'D', 'E', 'зөв(A-E)', 'тайлбар', 'хүндрэл', 'жил(ЭЕШ-д заавал)']);
            fputcsv($f, ['Математик', 'Тэгшитгэл', '2x + 6 = 10, x = ?', '1', '2', '3', '4', '5', 'B', '2x=4 тул x=2', 'easy', '2023']);
            fputcsv($f, ['Физик', 'Механик', 'g = ?', '9.8 м/с²', '10', '8.9', '11', '', 'A', '', 'easy', '']);
            fclose($f);
        };
        return response()->stream($callback, 200, $headers);
    }

    // ══════════════════════════════════════════════════════════
    // EXAM MANAGEMENT — show / edit / update / destroy
    // ══════════════════════════════════════════════════════════

    public function showExam(Exam $exam)
    {
        abort_unless($exam->created_by === Auth::id(), 403);
        $exam->load('subject', 'questions.answers', 'classroom');

        $sessions = ExamSession::where('exam_id', $exam->id)
            ->where('status', 'completed')
            ->with('user')
            ->latest()
            ->get();

        $stats = [
            'total'    => $sessions->count(),
            'avg'      => round($sessions->avg('percentage') ?? 0, 1),
            'best'     => round($sessions->max('percentage') ?? 0, 1),
            'passed'   => $sessions->where('percentage', '>=', $exam->passing_score)->count(),
        ];

        // Per-question accuracy
        $questionStats = collect();
        foreach ($exam->questions as $q) {
            $responses = DB::table('exam_responses')
                ->join('exam_sessions', 'exam_responses.exam_session_id', '=', 'exam_sessions.id')
                ->where('exam_sessions.exam_id', $exam->id)
                ->where('exam_responses.question_id', $q->id)
                ->select(DB::raw('COUNT(*) as total'), DB::raw('SUM(is_correct) as correct'))
                ->first();
            $questionStats->push([
                'question' => $q,
                'total'    => $responses->total ?? 0,
                'correct'  => $responses->correct ?? 0,
                'accuracy' => $responses->total > 0 ? round($responses->correct / $responses->total * 100) : null,
            ]);
        }

        return view('teacher.exams.show', compact('exam', 'sessions', 'stats', 'questionStats'));
    }

    public function editExam(Exam $exam)
    {
        abort_unless($exam->created_by === Auth::id(), 403);
        $subjects    = Subject::with('topics')->orderBy('name_mn')->get();
        $myQuestions = Question::with('subject', 'topic')
            ->where('created_by', Auth::id())
            ->where('is_active', true)
            ->get();
        $classrooms = \App\Models\Classroom::where('teacher_id', Auth::id())
            ->where('is_active', true)->get();
        $classrooms->each(fn($cl) => $cl->accepted_count = $cl->students()->wherePivot('status','accepted')->count());
        $exam->load('questions');

        return view('teacher.exams.create', compact('exam', 'subjects', 'myQuestions', 'classrooms'));
    }

    public function updateExam(Request $request, Exam $exam)
    {
        abort_unless($exam->created_by === Auth::id(), 403);
        $request->validate([
            'title_mn'         => 'required|string|max:200',
            'subject_id'       => 'nullable|exists:subjects,id',
            'duration_minutes' => 'required|integer|min:5|max:300',
            'passing_score'    => 'required|integer|min:0|max:100',
            'question_ids'     => 'required|array|min:1',
            'question_ids.*'   => 'exists:questions,id',
        ]);

        $classroom = null;
        if ($request->classroom_id) {
            $classroom = \App\Models\Classroom::where('id', $request->classroom_id)
                ->where('teacher_id', Auth::id())->first();
        }

        $exam->update([
            'title'            => $request->title_mn,
            'title_mn'         => $request->title_mn,
            'description'      => $request->description,
            'subject_id'       => $request->subject_id,
            'classroom_id'     => $classroom?->id,
            'duration_minutes' => $request->duration_minutes,
            'total_questions'  => count($request->question_ids),
            'passing_score'    => $request->passing_score,
            'is_random'        => (bool)$request->is_random,
            'is_active'        => $request->boolean('is_active', true),
        ]);

        $exam->questions()->sync(
            collect($request->question_ids)->mapWithKeys(fn($id, $i) => [$id => ['order' => $i + 1]])->toArray()
        );

        return redirect()->route('teacher.exams')->with('success', 'Шалгалт шинэчлэгдлээ!');
    }

    public function destroyExam(Exam $exam)
    {
        abort_unless($exam->created_by === Auth::id(), 403);
        abort_if($exam->sessions()->exists(), 422, 'Шалгалтыг сурагчид өгсөн тул устгах боломжгүй.');
        $exam->questions()->detach();
        $exam->delete();
        return back()->with('success', 'Шалгалт устгагдлаа.');
    }

    public function toggleExam(Exam $exam)
    {
        abort_unless($exam->created_by === Auth::id(), 403);
        $exam->update(['is_active' => !$exam->is_active]);
        return back()->with('success', 'Шалгалтын төлөв өөрчлөгдлөө.');
    }

    // ══════════════════════════════════════════════════════════
    // CLASSROOM PROGRESS — detailed progress report
    // ══════════════════════════════════════════════════════════

    public function classroomProgress(\App\Models\Classroom $classroom)
    {
        abort_unless($classroom->teacher_id === Auth::id(), 403);

        $studentIds = DB::table('classroom_students')
            ->where('classroom_id', $classroom->id)
            ->where('status', 'accepted')
            ->pluck('user_id');

        $students = User::whereIn('id', $studentIds)
            ->withCount(['examSessions as completed_exams' => fn($q) => $q->where('status', 'completed')])
            ->withAvg(['examSessions as avg_score' => fn($q) => $q->where('status', 'completed')], 'percentage')
            ->orderByDesc('xp_points')
            ->get();

        // Subject breakdown per student
        $subjects = Subject::whereHas('questions', fn($q) =>
            $q->whereHas('examResponses', fn($r) =>
                $r->whereHas('examSession', fn($s) => $s->whereIn('user_id', $studentIds))
            )
        )->get();

        // Weekly activity trend (last 4 weeks)
        $weeklyTrend = ExamSession::whereIn('user_id', $studentIds)
            ->where('status', 'completed')
            ->where('created_at', '>=', now()->subWeeks(4))
            ->selectRaw('YEARWEEK(created_at,1) as yw, COUNT(*) as sessions, AVG(percentage) as avg')
            ->groupBy('yw')->orderBy('yw')->get();

        // Exam results for this classroom's exams
        $examResults = Exam::where('classroom_id', $classroom->id)
            ->where('created_by', Auth::id())
            ->withCount(['sessions as attempt_count' => fn($q) => $q->where('status','completed')])
            ->withAvg(['sessions as avg_score' => fn($q) => $q->where('status','completed')], 'percentage')
            ->get();

        // Weak topics
        $weakTopics = UserWeakTopic::with('topic.subject')
            ->whereIn('user_id', $studentIds)
            ->select('topic_id', DB::raw('AVG(accuracy_rate) as avg_accuracy'), DB::raw('COUNT(DISTINCT user_id) as student_count'))
            ->where('accuracy_rate', '<', 60)
            ->groupBy('topic_id')
            ->orderBy('avg_accuracy')
            ->take(8)->get();

        return view('teacher.classrooms.progress', compact(
            'classroom', 'students', 'subjects', 'weeklyTrend', 'examResults', 'weakTopics'
        ));
    }

    // ══════════════════════════════════════════════════════════
    // STUDENT PROGRESS REPORT — detailed per student
    // ══════════════════════════════════════════════════════════

    public function studentProgress(User $user)
    {
        abort_unless($user->role === 'student', 404);

        // Verify this student belongs to one of this teacher's classrooms
        $teacherClassroomIds = \App\Models\Classroom::where('teacher_id', Auth::id())->pluck('id');
        abort_unless(
            DB::table('classroom_students')
                ->whereIn('classroom_id', $teacherClassroomIds)
                ->where('user_id', $user->id)
                ->exists(),
            403
        );

        // Last 30 days activity
        $dailyActivity = ExamSession::where('user_id', $user->id)
            ->where('status', 'completed')
            ->where('created_at', '>=', now()->subDays(30))
            ->selectRaw('DATE(created_at) as date, COUNT(*) as sessions, AVG(percentage) as avg_score')
            ->groupBy('date')->orderBy('date')->get();

        // Subject accuracy
        $subjectAccuracy = DB::table('exam_responses')
            ->join('exam_sessions', 'exam_responses.exam_session_id', '=', 'exam_sessions.id')
            ->join('questions', 'exam_responses.question_id', '=', 'questions.id')
            ->join('subjects', 'questions.subject_id', '=', 'subjects.id')
            ->where('exam_sessions.user_id', $user->id)
            ->where('exam_sessions.status', 'completed')
            ->select('subjects.name_mn', 'subjects.color',
                DB::raw('AVG(exam_responses.is_correct)*100 as accuracy'),
                DB::raw('COUNT(*) as total'))
            ->groupBy('subjects.id', 'subjects.name_mn', 'subjects.color')
            ->get();

        // Score trend (last 20 sessions)
        $scoreTrend = ExamSession::where('user_id', $user->id)
            ->where('status', 'completed')
            ->with('exam.subject')
            ->latest()->take(20)->get()->reverse()->values();

        // Weak topics
        $weakTopics = UserWeakTopic::where('user_id', $user->id)
            ->with('topic.subject')
            ->orderBy('accuracy_rate')
            ->take(10)->get();

        // XP history (last 10)
        $xpHistory = XpTransaction::where('user_id', $user->id)
            ->latest()->take(10)->get();

        // Classroom exams taken by this student
        $classroomExams = ExamSession::where('user_id', $user->id)
            ->where('status', 'completed')
            ->whereHas('exam', fn($q) => $q->whereIn('classroom_id', $teacherClassroomIds))
            ->with('exam')
            ->latest()->take(15)->get();

        return view('teacher.students.progress', compact(
            'user', 'dailyActivity', 'subjectAccuracy', 'scoreTrend',
            'weakTopics', 'xpHistory', 'classroomExams'
        ));
    }

    // ══════════════════════════════════════════════════════════
    // LEARNING ANALYTICS — суралцах хэв маягийн шинжилгээ
    // ══════════════════════════════════════════════════════════

    public function learningAnalytics(Request $request)
    {
        $myClassroomIds = \App\Models\Classroom::where('teacher_id', Auth::id())->pluck('id');
        $myStudentIds   = DB::table('classroom_students')
            ->whereIn('classroom_id', $myClassroomIds)
            ->where('status', 'accepted')
            ->pluck('user_id');

        $period = $request->period ?? '30';
        $from   = now()->subDays((int)$period);

        // Time-of-day activity (хэдэн цагт суралцдаг вэ)
        $hourlyActivity = ExamSession::whereIn('user_id', $myStudentIds)
            ->where('created_at', '>=', $from)
            ->where('status', 'completed')
            ->selectRaw('HOUR(created_at) as hour, COUNT(*) as sessions, AVG(percentage) as avg_score')
            ->groupBy('hour')->orderBy('hour')->get();

        // Day-of-week (долоо хоногийн аль өдөр идэвхтэй)
        $weekdayActivity = ExamSession::whereIn('user_id', $myStudentIds)
            ->where('created_at', '>=', $from)
            ->where('status', 'completed')
            ->selectRaw('DAYOFWEEK(created_at) as dow, COUNT(*) as sessions, AVG(percentage) as avg_score')
            ->groupBy('dow')->orderBy('dow')->get();

        // Subject performance heatmap
        $subjectPerformance = DB::table('exam_responses')
            ->join('exam_sessions', 'exam_responses.exam_session_id', '=', 'exam_sessions.id')
            ->join('questions', 'exam_responses.question_id', '=', 'questions.id')
            ->join('subjects', 'questions.subject_id', '=', 'subjects.id')
            ->whereIn('exam_sessions.user_id', $myStudentIds)
            ->where('exam_sessions.created_at', '>=', $from)
            ->where('exam_sessions.status', 'completed')
            ->select('subjects.id', 'subjects.name_mn', 'subjects.color',
                DB::raw('AVG(exam_responses.is_correct)*100 as accuracy'),
                DB::raw('COUNT(*) as attempts'),
                DB::raw('COUNT(DISTINCT exam_sessions.user_id) as student_count'))
            ->groupBy('subjects.id', 'subjects.name_mn', 'subjects.color')
            ->orderByDesc('accuracy')
            ->get();

        // Score distribution (0-9, 10-19, ..., 90-100)
        $scoreDistribution = collect(range(0, 9))->map(function ($i) use ($myStudentIds, $from) {
            $min = $i * 10;
            $max = $min + 9;
            return [
                'range' => $min . '–' . ($i === 9 ? 100 : $max),
                'count' => ExamSession::whereIn('user_id', $myStudentIds)
                    ->where('status', 'completed')
                    ->where('created_at', '>=', $from)
                    ->whereBetween('percentage', [$min, $i === 9 ? 100 : $max])
                    ->count(),
            ];
        });

        // Improvement tracking (first vs last 10 sessions per student)
        $improvements = User::whereIn('id', $myStudentIds)
            ->withCount(['examSessions as completed_exams' => fn($q) => $q->where('status', 'completed')])
            ->having('completed_exams', '>=', 5)
            ->get()
            ->map(function ($student) {
                $first5avg = ExamSession::where('user_id', $student->id)
                    ->where('status', 'completed')->oldest()->take(5)->avg('percentage');
                $last5avg  = ExamSession::where('user_id', $student->id)
                    ->where('status', 'completed')->latest()->take(5)->avg('percentage');
                $student->first_avg = round($first5avg ?? 0, 1);
                $student->last_avg  = round($last5avg ?? 0, 1);
                $student->improvement = round(($last5avg ?? 0) - ($first5avg ?? 0), 1);
                return $student;
            })
            ->sortByDesc('improvement')
            ->take(10);

        // Retention — хэдэн сурагч дараалсан 7 хоногт идэвхтэй байгаа
        $retentionWeeks = collect(range(0, 3))->map(function ($w) use ($myStudentIds) {
            $start = now()->subWeeks($w + 1)->startOfWeek();
            $end   = now()->subWeeks($w)->endOfWeek();
            return [
                'week'    => 'W-' . ($w + 1),
                'active'  => ExamSession::whereIn('user_id', $myStudentIds)
                    ->whereBetween('created_at', [$start, $end])
                    ->distinct('user_id')->count('user_id'),
                'total'   => $myStudentIds->count(),
            ];
        })->reverse()->values();

        // Top improvers & at-risk students
        $atRiskStudents = User::whereIn('id', $myStudentIds)
            ->whereHas('examSessions', fn($q) => $q->where('status', 'completed'))
            ->withAvg(['examSessions as avg_score' => fn($q) => $q->where('status', 'completed')], 'percentage')
            ->having('avg_score', '<', 50)
            ->orWhereIn('id', $myStudentIds)
            ->whereDoesntHave('examSessions', fn($q) => $q->where('created_at', '>=', now()->subDays(14)))
            ->take(8)->get();

        return view('teacher.learning-analytics', compact(
            'hourlyActivity', 'weekdayActivity', 'subjectPerformance',
            'scoreDistribution', 'improvements', 'retentionWeeks',
            'atRiskStudents', 'period', 'myStudentIds'
        ));
    }

    // ══════════════════════════════════════════════════════════
    // ЭЦЭГ ЭХД ТАЙЛАН ИЛГЭЭХ
    // ══════════════════════════════════════════════════════════

    public function sendParentReport(Request $request, User $student)
    {
        abort_unless($student->role === 'student', 404);

        // Verify ownership
        $teacherClassroomIds = \App\Models\Classroom::where('teacher_id', Auth::id())->pluck('id');
        abort_unless(
            DB::table('classroom_students')
                ->whereIn('classroom_id', $teacherClassroomIds)
                ->where('user_id', $student->id)
                ->exists(),
            403
        );

        $request->validate([
            'parent_email' => 'required|email',
            'period_days'  => 'required|integer|min:7|max:90',
            'notes'        => 'nullable|string|max:500',
        ]);

        $from = now()->subDays($request->period_days);

        $sessions = ExamSession::where('user_id', $student->id)
            ->where('status', 'completed')
            ->where('created_at', '>=', $from)
            ->with('exam.subject')
            ->latest()->get();

        $subjectStats = DB::table('exam_responses')
            ->join('exam_sessions', 'exam_responses.exam_session_id', '=', 'exam_sessions.id')
            ->join('questions', 'exam_responses.question_id', '=', 'questions.id')
            ->join('subjects', 'questions.subject_id', '=', 'subjects.id')
            ->where('exam_sessions.user_id', $student->id)
            ->where('exam_sessions.created_at', '>=', $from)
            ->where('exam_sessions.status', 'completed')
            ->select('subjects.name_mn', DB::raw('AVG(exam_responses.is_correct)*100 as accuracy'), DB::raw('COUNT(*) as total'))
            ->groupBy('subjects.id', 'subjects.name_mn')
            ->get();

        $weakTopics = UserWeakTopic::where('user_id', $student->id)
            ->with('topic.subject')->orderBy('accuracy_rate')->take(5)->get();

        // Send email
        try {
            \Illuminate\Support\Facades\Mail::send(
                'emails.parent-report',
                compact('student', 'sessions', 'subjectStats', 'weakTopics', 'request'),
                function ($mail) use ($request, $student) {
                    $mail->to($request->parent_email)
                         ->subject($student->name . ' — Суралцах явцын тайлан · ' . now()->format('Y.m.d'));
                }
            );
            return back()->with('success', "Тайлан {$request->parent_email} хаяг руу илгээгдлээ!");
        } catch (\Exception $e) {
            return back()->with('error', 'И-мэйл илгээхэд алдаа гарлаа: ' . $e->getMessage());
        }
    }
}

