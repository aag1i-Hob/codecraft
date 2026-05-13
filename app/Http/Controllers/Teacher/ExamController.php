<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Requests\Teacher\StoreExamRequest;
use App\Models\Classroom;
use App\Models\Exam;
use App\Models\ExamOverride;
use App\Models\ExamSession;
use App\Models\Question;
use App\Models\Subject;
use App\Services\Notification\StudentNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Багшийн шалгалтын удирдлага.
 *
 * Сайжруулалт:
 *   • Policy-ээр ownership шалгана (controller дотор abort_unless байхгүй)
 *   • Draft хадгалах боломж
 *   • showExam-д N+1 query арилгасан — нэг query-ээр бүх асуултын stats авна
 *   • Notification framework ашигладаг (DB::insert хийхгүй)
 *   • Manual grading (gradeSession) нэмэгдсэн — багш оноо засах, comment өгөх
 */
class ExamController extends BaseTeacherController
{
    public function index(Request $request)
    {
        $exams = Exam::with('subject', 'classroom')
            ->where('created_by', $this->uid())
            ->when($request->subject_id,   fn ($q) => $q->where('subject_id', $request->subject_id))
            ->when($request->classroom_id, fn ($q) => $q->where('classroom_id', $request->classroom_id))
            ->when($request->status === 'draft',     fn ($q) => $q->where('is_draft', true))
            ->when($request->status === 'published', fn ($q) => $q->where('is_draft', false))
            ->withCount(['sessions as completed_count' => fn ($q) => $q->where('status', 'completed')])
            ->latest()->paginate(15)->withQueryString();

        $subjects        = Subject::orderBy('name_mn')->get();
        $myQuestionCount = Question::where('created_by', $this->uid())
                            ->where('status', 'published')->count();

        return view('teacher.exams.index', compact('exams', 'subjects', 'myQuestionCount'));
    }

    public function create()
    {
        $data = $this->loadExamFormData();
        return view('teacher.exams.create', $data);
    }

    public function edit(Exam $exam)
    {
        $this->authorize('update', $exam);
        $exam->load('questions');
        $data = $this->loadExamFormData();
        return view('teacher.exams.create', array_merge($data, compact('exam')));
    }

    public function store(StoreExamRequest $request, StudentNotificationService $notifier)
    {
        $classroom = $this->resolveOwnedClassroom($request->classroom_id);

        $exam = Exam::create([
            'title'              => $request->title_mn,
            'title_mn'           => $request->title_mn,
            'description'        => $request->description,
            'subject_id'         => $request->subject_id,
            'classroom_id'       => $classroom?->id,
            'created_by'         => $this->uid(),
            'type'               => 'practice',
            'duration_minutes'   => $request->duration_minutes,
            'total_questions'    => count($request->question_ids),
            'passing_score'      => $request->passing_score,
            'available_from'     => $request->available_from,
            'available_until'    => $request->available_until,
            'is_random'          => $request->boolean('is_random'),
            'show_answers_after' => true,
            'is_active'          => true,
            'is_free'            => true,
            'is_draft'           => $request->boolean('is_draft'),
        ]);

        $exam->questions()->sync(
            collect($request->question_ids)
                ->mapWithKeys(fn ($id, $i) => [$id => ['order' => $i + 1]])
                ->toArray()
        );

        // Notification — зөвхөн draft биш үед явуулна
        $notifiedCount = 0;
        if ($classroom && !$exam->is_draft) {
            $notifiedCount = $notifier->classroomExamCreated($exam, $classroom);
        }

        $this->flushStats();

        $msg = $exam->is_draft
            ? 'Шалгалт ноорог болж хадгалагдлаа.'
            : 'Шалгалт үүсгэгдлээ!'
              . ($notifiedCount > 0 ? " {$notifiedCount} сурагчид мэдэгдэл явуулагдлаа." : '');
        return redirect()->route('teacher.exams.index')->with('success', $msg);
    }

    public function update(StoreExamRequest $request, Exam $exam, StudentNotificationService $notifier)
    {
        $this->authorize('update', $exam);

        $wasInDraft = $exam->is_draft;
        $classroom  = $this->resolveOwnedClassroom($request->classroom_id);

        $exam->update([
            'title'            => $request->title_mn,
            'title_mn'         => $request->title_mn,
            'description'      => $request->description,
            'subject_id'       => $request->subject_id,
            'classroom_id'     => $classroom?->id,
            'duration_minutes' => $request->duration_minutes,
            'total_questions'  => count($request->question_ids),
            'passing_score'    => $request->passing_score,
            'available_from'   => $request->available_from,
            'available_until'  => $request->available_until,
            'is_random'        => $request->boolean('is_random'),
            'is_active'        => $request->boolean('is_active', true),
            'is_draft'         => $request->boolean('is_draft'),
        ]);

        $exam->questions()->sync(
            collect($request->question_ids)
                ->mapWithKeys(fn ($id, $i) => [$id => ['order' => $i + 1]])
                ->toArray()
        );

        // Draft → Published болсон үед сурагчдад мэдэгдэх
        if ($wasInDraft && !$exam->is_draft && $classroom) {
            $notifier->classroomExamCreated($exam, $classroom);
        }

        return redirect()->route('teacher.exams.index')->with('success', 'Шалгалт шинэчлэгдлээ!');
    }

    /** Шалгалтыг өгсөн хэрэглэгчийн дэлгэрэнгүй, асуулт тус бүрийн статистик. */
    public function show(Exam $exam)
    {
        $this->authorize('view', $exam);
        $exam->load('subject', 'questions.answers', 'classroom');

        $sessions = ExamSession::where('exam_id', $exam->id)
            ->where('status', 'completed')
            ->with('user', 'override')
            ->latest()->get();

        $stats = [
            'total'  => $sessions->count(),
            'avg'    => round($sessions->avg('percentage') ?? 0, 1),
            'best'   => round($sessions->max('percentage') ?? 0, 1),
            'passed' => $sessions->where('percentage', '>=', $exam->passing_score)->count(),
        ];

        // ═══ N+1 ALIAS — single query for ALL question stats ═══
        $questionStats = $this->questionAccuracyMap($exam);

        return view('teacher.exams.show', compact('exam', 'sessions', 'stats', 'questionStats'));
    }

    public function destroy(Exam $exam)
    {
        $this->authorize('delete', $exam);
        $exam->questions()->detach();
        $exam->delete();
        $this->flushStats();
        return back()->with('success', 'Шалгалт устгагдлаа.');
    }

    public function toggle(Exam $exam)
    {
        $this->authorize('update', $exam);
        $exam->update(['is_active' => !$exam->is_active]);
        return back()->with('success', 'Шалгалтын төлөв өөрчлөгдлөө.');
    }

    // ═══════════════════════════════════════════════════════════
    //  MANUAL GRADING — багш гар үнэлгээ хийх
    // ═══════════════════════════════════════════════════════════

    public function gradeSession(Request $request, ExamSession $session)
    {
        // Багш зөвхөн өөрийн шалгалтын сессийг оноо засна
        $exam = $session->exam;
        $this->authorize('grade', $exam);

        $request->validate([
            'adjusted_percentage' => 'required|integer|min:0|max:100',
            'teacher_comment'     => 'nullable|string|max:1000',
            'reason'              => 'nullable|string|max:255',
        ]);

        $totalQuestions = $session->total_questions ?: 1;
        $adjustedScore  = (int) round($request->adjusted_percentage / 100 * $totalQuestions);

        ExamOverride::updateOrCreate(
            ['exam_session_id' => $session->id],
            [
                'teacher_id'          => $this->uid(),
                'original_score'      => $session->score,
                'adjusted_score'      => $adjustedScore,
                'original_percentage' => $session->percentage,
                'adjusted_percentage' => $request->adjusted_percentage,
                'teacher_comment'     => $request->teacher_comment,
                'reason'              => $request->reason,
            ]
        );

        // Сессийн оноог update хийнэ (override хадгалагдсан байгаа)
        $session->update([
            'score'      => $adjustedScore,
            'percentage' => $request->adjusted_percentage,
        ]);

        return back()->with('success', 'Үнэлгээ шинэчлэгдлээ.');
    }

    // ═══════════════════════════════════════════════════════════
    //  Private helpers
    // ═══════════════════════════════════════════════════════════

    /** Багш зөвхөн өөрийн ангид холбоогүй classroom_id-г null болгоно. */
    private function resolveOwnedClassroom(?int $classroomId): ?Classroom
    {
        if (!$classroomId) return null;
        return Classroom::where('id', $classroomId)
            ->where('teacher_id', $this->uid())
            ->first();
    }

    private function loadExamFormData(): array
    {
        $subjects    = Subject::with('topics')->orderBy('name_mn')->get();
        $myQuestions = Question::with('subject', 'topic')
            ->where('created_by', $this->uid())
            ->where('is_active', true)
            ->where('status', 'published')
            ->get();

        $classrooms = Classroom::where('teacher_id', $this->uid())
            ->where('is_active', true)
            ->withCount(['students as accepted_count' => function ($q) {
                try { $q->wherePivot('status', 'accepted'); } catch (\Throwable $e) { /* ignore */ }
            }])
            ->get();

        return compact('subjects', 'myQuestions', 'classrooms');
    }

    /** N+1 fix — нэг query-ээр бүх асуултын accuracy авна. */
    private function questionAccuracyMap(Exam $exam): \Illuminate\Support\Collection
    {
        $aggregate = DB::table('exam_responses')
            ->join('exam_sessions', 'exam_responses.exam_session_id', '=', 'exam_sessions.id')
            ->where('exam_sessions.exam_id', $exam->id)
            ->select(
                'exam_responses.question_id',
                DB::raw('COUNT(*) as total'),
                DB::raw('SUM(exam_responses.is_correct) as correct')
            )
            ->groupBy('exam_responses.question_id')
            ->get()->keyBy('question_id');

        return $exam->questions->map(function ($q) use ($aggregate) {
            $row     = $aggregate->get($q->id);
            $total   = (int) ($row->total   ?? 0);
            $correct = (int) ($row->correct ?? 0);
            return [
                'question' => $q,
                'total'    => $total,
                'correct'  => $correct,
                'accuracy' => $total > 0 ? round($correct / $total * 100) : null,
            ];
        });
    }
}
