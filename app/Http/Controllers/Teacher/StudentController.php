<?php

namespace App\Http\Controllers\Teacher;

use App\Models\Classroom;
use App\Models\ExamSession;
use App\Models\User;
use App\Models\UserWeakTopic;
use App\Models\XpTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Багшийн сурагчдын удирдлага.
 *
 *   • Зөвхөн өөрийн ангийн сурагчид
 *   • Дэлгэрэнгүй progress (өдөр тутмын идэвх, сэдвийн зөвшил, weak topics)
 *   • Эцэг эхэд тайлан илгээх
 *   • Ownership check-ийг helper-т нэгтгэсэн
 */
class StudentController extends BaseTeacherController
{
    public function index(Request $request)
    {
        $studentIds = $this->stats->studentIds();

        $students = User::where('role', 'student')
            ->whereIn('id', $studentIds)
            ->when($request->q, fn ($q) => $q->where(fn ($x) =>
                $x->where('name', 'like', "%{$request->q}%")
                  ->orWhere('email', 'like', "%{$request->q}%")
            ))
            ->when($request->grade, fn ($q) => $q->where('grade', $request->grade))
            ->when($request->classroom_id, fn ($q) => $q->whereHas('classrooms',
                fn ($c) => $c->where('classrooms.id', $request->classroom_id)
            ))
            ->withCount(['examSessions as completed_exams' => fn ($q) => $q->where('status', 'completed')])
            ->withAvg(['examSessions as avg_score' => fn ($q) => $q->where('status', 'completed')], 'percentage')
            ->orderByDesc('xp_points')
            ->paginate(25)
            ->withQueryString();

        $classrooms = Classroom::where('teacher_id', $this->uid())->get();

        return view('teacher.students.index', compact('students', 'classrooms'));
    }

    public function show(User $user)
    {
        $this->verifyOwnsStudent($user);

        $recentSessions = $user->examSessions()
            ->with('exam.subject')->where('status', 'completed')
            ->latest()->take(10)->get();

        $weakTopics = UserWeakTopic::where('user_id', $user->id)
            ->with('topic.subject')->orderBy('accuracy_rate')->take(10)->get();

        $subjectStats = ExamSession::where('user_id', $user->id)
            ->where('status', 'completed')
            ->join('exams', 'exam_sessions.exam_id', '=', 'exams.id')
            ->join('subjects', 'exams.subject_id', '=', 'subjects.id')
            ->select(
                'subjects.name_mn',
                DB::raw('AVG(exam_sessions.percentage) as avg_score'),
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('subjects.id', 'subjects.name_mn')->get();

        return view('teacher.students.show', compact('user', 'recentSessions', 'weakTopics', 'subjectStats'));
    }

    /** Сурагчийн нарийн progress тайлан. */
    public function progress(User $user)
    {
        $this->verifyOwnsStudent($user);

        $teacherClassroomIds = $this->stats->classroomIds();

        $dailyActivity = ExamSession::where('user_id', $user->id)
            ->where('status', 'completed')
            ->where('created_at', '>=', now()->subDays(30))
            ->selectRaw('DATE(created_at) as date, COUNT(*) as sessions, AVG(percentage) as avg_score')
            ->groupBy('date')->orderBy('date')->get();

        $subjectAccuracy = DB::table('exam_responses')
            ->join('exam_sessions', 'exam_responses.exam_session_id', '=', 'exam_sessions.id')
            ->join('questions',     'exam_responses.question_id',    '=', 'questions.id')
            ->join('subjects',      'questions.subject_id',          '=', 'subjects.id')
            ->where('exam_sessions.user_id', $user->id)
            ->where('exam_sessions.status', 'completed')
            ->select(
                'subjects.name_mn', 'subjects.color',
                DB::raw('AVG(exam_responses.is_correct)*100 as accuracy'),
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('subjects.id', 'subjects.name_mn', 'subjects.color')
            ->get();

        $scoreTrend = ExamSession::where('user_id', $user->id)
            ->where('status', 'completed')->with('exam.subject')
            ->latest()->take(20)->get()->reverse()->values();

        $weakTopics = UserWeakTopic::where('user_id', $user->id)
            ->with('topic.subject')->orderBy('accuracy_rate')->take(10)->get();

        $xpHistory = XpTransaction::where('user_id', $user->id)->latest()->take(10)->get();

        $classroomExams = ExamSession::where('user_id', $user->id)
            ->where('status', 'completed')
            ->whereHas('exam', fn ($q) => $q->whereIn('classroom_id', $teacherClassroomIds))
            ->with('exam')
            ->latest()->take(15)->get();

        return view('teacher.students.progress', compact(
            'user', 'dailyActivity', 'subjectAccuracy', 'scoreTrend',
            'weakTopics', 'xpHistory', 'classroomExams'
        ));
    }

    /** Эцэг эхэд имэйлээр тайлан. */
    public function sendParentReport(Request $request, User $user)
    {
        $this->verifyOwnsStudent($user);

        $request->validate([
            'parent_email' => 'required|email',
            'period_days'  => 'required|integer|min:7|max:90',
            'notes'        => 'nullable|string|max:500',
        ]);

        $from = now()->subDays($request->period_days);

        $sessions = ExamSession::where('user_id', $user->id)
            ->where('status', 'completed')
            ->where('created_at', '>=', $from)
            ->with('exam.subject')->latest()->get();

        $subjectStats = DB::table('exam_responses')
            ->join('exam_sessions', 'exam_responses.exam_session_id', '=', 'exam_sessions.id')
            ->join('questions',     'exam_responses.question_id',    '=', 'questions.id')
            ->join('subjects',      'questions.subject_id',          '=', 'subjects.id')
            ->where('exam_sessions.user_id', $user->id)
            ->where('exam_sessions.created_at', '>=', $from)
            ->where('exam_sessions.status', 'completed')
            ->select('subjects.name_mn',
                DB::raw('AVG(exam_responses.is_correct)*100 as accuracy'),
                DB::raw('COUNT(*) as total'))
            ->groupBy('subjects.id', 'subjects.name_mn')->get();

        $weakTopics = UserWeakTopic::where('user_id', $user->id)
            ->with('topic.subject')->orderBy('accuracy_rate')->take(5)->get();

        try {
            Mail::send(
                'emails.parent-report',
                ['student' => $user, 'sessions' => $sessions,
                 'subjectStats' => $subjectStats, 'weakTopics' => $weakTopics,
                 'request' => $request],
                function ($mail) use ($request, $user) {
                    $mail->to($request->parent_email)
                         ->subject($user->name . ' — Суралцах явцын тайлан · ' . now()->format('Y.m.d'));
                }
            );
            return back()->with('success', "Тайлан {$request->parent_email} хаяг руу илгээгдлээ!");
        } catch (\Throwable $e) {
            return back()->with('error', 'И-мэйл илгээхэд алдаа: ' . $e->getMessage());
        }
    }

    // ═══════════════════════════════════════════════════════════
    //  Private
    // ═══════════════════════════════════════════════════════════

    /** Тус сурагч багшийн ангид байгаа эсэхийг шалгана. */
    private function verifyOwnsStudent(User $student): void
    {
        abort_unless($student->role === 'student', 404);

        $classroomIds = $this->stats->classroomIds();
        $exists = DB::table('classroom_students')
            ->whereIn('classroom_id', $classroomIds)
            ->where('user_id', $student->id)
            ->exists();

        abort_unless($exists, 403, 'Энэ сурагч таны ангид байхгүй байна.');
    }
}
