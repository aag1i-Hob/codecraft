<?php

namespace App\Http\Controllers\Teacher;

use App\Models\Classroom;
use App\Models\ExamSession;
use App\Models\User;
use App\Models\UserWeakTopic;
use App\Notifications\ClassroomInvitationNotification;
use App\Services\AI\AIReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Багшийн ангийн удирдлага.
 *
 * Сайжруулалт:
 *   • abort_unless дахин дахин биш — Policy ашигладаг
 *   • DB::table('notifications')->insert() гар бичсэнийг арилгасан, framework ашигладаг
 *   • Index хуудас — pending тоог нэг query-ээр (өмнө classroom тус бүрд тус тус query явсан)
 *   • Аналитикын query-ийн N+1-ийг арилгасан
 */
class ClassroomController extends BaseTeacherController
{
    public function index()
    {
        $classroomIds = Classroom::where('teacher_id', $this->uid())->pluck('id');

        // Pending тоо — нэг query
        $pendingCounts = DB::table('classroom_students')
            ->whereIn('classroom_id', $classroomIds)
            ->where('status', 'pending')
            ->select('classroom_id', DB::raw('COUNT(*) as c'))
            ->groupBy('classroom_id')->pluck('c', 'classroom_id');

        // Accepted тоо — wherePivot нь Laravel 12-д subquery дотор ажиллахгүй тул тусдаа query
        $acceptedCounts = DB::table('classroom_students')
            ->whereIn('classroom_id', $classroomIds)
            ->where('status', 'accepted')
            ->select('classroom_id', DB::raw('COUNT(*) as c'))
            ->groupBy('classroom_id')->pluck('c', 'classroom_id');

        $classrooms = Classroom::where('teacher_id', $this->uid())
            ->latest()->get()
            ->map(function ($c) use ($pendingCounts, $acceptedCounts) {
                $c->pending_count  = (int) ($pendingCounts->get($c->id) ?? 0);
                $c->accepted_count = (int) ($acceptedCounts->get($c->id) ?? 0);
                return $c;
            });

        return view('teacher.classrooms.index', compact('classrooms'));
    }

    public function create()
    {
        return view('teacher.classrooms.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'        => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
        ]);

        $classroom = Classroom::create([
            'teacher_id'  => $this->uid(),
            'name'        => $request->name,
            'description' => $request->description,
            'code'        => Classroom::generateCode(),
            'is_active'   => true,
        ]);

        $this->flushStats();

        return redirect()->route('teacher.classrooms.show', $classroom)
            ->with('success', 'Анги үүсгэгдлээ! Кодоор сурагчдыг урьж болно.');
    }

    public function show(Classroom $classroom)
    {
        $this->authorize('view', $classroom);

        $classroom->load(['students' => function ($q) {
            $q->withPivot('status', 'invited_email', 'joined_at')
              ->withCount(['examSessions as completed_exams' => fn ($q) => $q->where('status', 'completed')])
              ->withAvg(['examSessions as avg_score' => fn ($q) => $q->where('status', 'completed')], 'percentage');
        }]);

        $accepted = $classroom->students->filter(fn ($s) => ($s->pivot->status ?? '') === 'accepted');
        $stats = [
            'total'     => $accepted->count(),
            'avg_score' => $accepted->avg('avg_score') ? round($accepted->avg('avg_score'), 1) : 0,
            'pending'   => $classroom->students->filter(fn ($s) => ($s->pivot->status ?? '') === 'pending')->count(),
        ];

        return view('teacher.classrooms.show', compact('classroom', 'stats'));
    }

    public function update(Request $request, Classroom $classroom)
    {
        $this->authorize('update', $classroom);

        $request->validate([
            'name'        => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
            'is_active'   => 'nullable|boolean',
        ]);

        $classroom->update([
            'name'        => $request->name,
            'description' => $request->description,
            'is_active'   => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Анги шинэчлэгдлээ.');
    }

    public function destroy(Classroom $classroom)
    {
        $this->authorize('delete', $classroom);
        $classroom->students()->detach();
        $classroom->delete();
        $this->flushStats();
        return redirect()->route('teacher.classrooms.index')->with('success', 'Анги устгагдлаа.');
    }

    // ═══════════════════════════════════════════════════════════
    //  ИРИЛГА — Сурагч урих/зөвшөөрөх/татгалзах
    // ═══════════════════════════════════════════════════════════

    public function invite(Request $request, Classroom $classroom)
    {
        $this->authorize('manageStudents', $classroom);

        $request->validate(['emails' => 'required|string']);

        $emails = collect(explode(',', $request->emails))
            ->map(fn ($e) => trim($e))
            ->filter(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL))
            ->unique();

        $added    = 0;
        $notFound = [];
        $already  = [];

        foreach ($emails as $email) {
            $user = User::where('email', $email)->where('role', 'student')->first();

            if (!$user) { $notFound[] = $email; continue; }

            if ($classroom->students()->where('user_id', $user->id)->exists()) {
                $already[] = $user->name;
                continue;
            }

            $token = Str::random(32);
            $classroom->students()->attach($user->id, [
                'invited_email' => $email,
                'status'        => 'pending',
                'token'         => $token,
                'joined_at'     => null,
            ]);

            $user->notify(new ClassroomInvitationNotification($classroom, $token));
            $added++;
        }

        $this->flushStats();

        $msg = [];
        if ($added)    $msg[] = "{$added} сурагчид урилга илгээгдлээ.";
        if ($notFound) $msg[] = 'Олдоогүй: ' . implode(', ', $notFound);
        if ($already)  $msg[] = 'Аль хэдийн байгаа: ' . implode(', ', $already);

        return back()->with($added > 0 ? 'success' : 'error', implode(' ', $msg) ?: 'Нэмэгдсэн зүйл байхгүй.');
    }

    public function accept(Request $request)
    {
        $token = $request->token;
        $pivot = DB::table('classroom_students')->where('token', $token)
                    ->where('status', 'pending')->first();

        if (!$pivot) {
            return redirect()->route('dashboard')->with('error', 'Урилга олдоогүй эсвэл хугацаа дууссан.');
        }

        DB::table('classroom_students')
            ->where('id', $pivot->id)
            ->update(['status' => 'accepted', 'joined_at' => now(), 'token' => null]);

        DB::table('notifications')
            ->where('notifiable_id', Auth::id())
            ->whereRaw("JSON_EXTRACT(data, '$.token') = ?", [$token])
            ->update(['read_at' => now()]);

        $classroom = Classroom::find($pivot->classroom_id);
        return redirect()->route('dashboard')->with('success', '"' . $classroom->name . '" ангид нэгдлээ! 🎉');
    }

    public function decline(Request $request)
    {
        $token = $request->token;
        $pivot = DB::table('classroom_students')->where('token', $token)->first();

        if ($pivot) {
            DB::table('classroom_students')->where('id', $pivot->id)->update(['status' => 'declined']);
            DB::table('notifications')
                ->where('notifiable_id', Auth::id())
                ->whereRaw("JSON_EXTRACT(data, '$.token') = ?", [$token])
                ->update(['read_at' => now()]);
        }

        return redirect()->route('dashboard')->with('info', 'Урилга татгалзагдлаа.');
    }

    public function removeStudent(Classroom $classroom, User $user)
    {
        $this->authorize('manageStudents', $classroom);
        $classroom->students()->detach($user->id);
        $this->flushStats();
        return back()->with('success', 'Сурагч хасагдлаа.');
    }

    // ═══════════════════════════════════════════════════════════
    //  АНАЛИТИК
    // ═══════════════════════════════════════════════════════════

    public function analytics(Classroom $classroom)
    {
        $this->authorize('view', $classroom);

        $studentIds = $this->acceptedStudentIds($classroom);

        $subjectStats = ExamSession::whereIn('user_id', $studentIds)
            ->where('status', 'completed')
            ->join('exams',    'exam_sessions.exam_id',  '=', 'exams.id')
            ->join('subjects', 'exams.subject_id',       '=', 'subjects.id')
            ->select(
                'subjects.name_mn',
                DB::raw('AVG(exam_sessions.percentage) as avg_score'),
                DB::raw('COUNT(*) as total'),
                DB::raw('MIN(exam_sessions.percentage) as min_score'),
                DB::raw('MAX(exam_sessions.percentage) as max_score')
            )
            ->groupBy('subjects.id', 'subjects.name_mn')
            ->get();

        $weakTopics = UserWeakTopic::whereIn('user_id', $studentIds)
            ->with('topic.subject')
            ->select(
                'topic_id',
                DB::raw('AVG(accuracy_rate) as avg_accuracy'),
                DB::raw('COUNT(*) as student_count')
            )
            ->where('accuracy_rate', '<', 60)
            ->groupBy('topic_id')
            ->orderBy('avg_accuracy')->take(10)->get();

        $activityTrend = ExamSession::whereIn('user_id', $studentIds)
            ->where('status', 'completed')
            ->where('created_at', '>=', now()->subDays(14))
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count, AVG(percentage) as avg_score')
            ->groupBy('date')->orderBy('date')->get();

        $students = $classroom->students()->wherePivot('status', 'accepted')
            ->withCount(['examSessions as completed_exams' => fn ($q) => $q->where('status', 'completed')])
            ->withAvg(['examSessions as avg_score' => fn ($q) => $q->where('status', 'completed')], 'percentage')
            ->orderByDesc('xp_points')->get();

        return view('teacher.classrooms.analytics', compact(
            'classroom', 'subjectStats', 'weakTopics', 'activityTrend', 'students'
        ));
    }

    /** Дэлгэрэнгүй progress — өмнөх `classroomProgress` method-той ижил. */
    public function progress(Classroom $classroom)
    {
        $this->authorize('view', $classroom);

        $studentIds = $this->acceptedStudentIds($classroom);

        $students = User::whereIn('id', $studentIds)
            ->withCount(['examSessions as completed_exams' => fn ($q) => $q->where('status', 'completed')])
            ->withAvg(['examSessions as avg_score' => fn ($q) => $q->where('status', 'completed')], 'percentage')
            ->orderByDesc('xp_points')->get();

        $weeklyTrend = ExamSession::whereIn('user_id', $studentIds)
            ->where('status', 'completed')
            ->where('created_at', '>=', now()->subWeeks(4))
            ->selectRaw('YEARWEEK(created_at,1) as yw, COUNT(*) as sessions, AVG(percentage) as avg')
            ->groupBy('yw')->orderBy('yw')->get();

        $examResults = \App\Models\Exam::where('classroom_id', $classroom->id)
            ->where('created_by', $this->uid())
            ->withCount(['sessions as attempt_count' => fn ($q) => $q->where('status', 'completed')])
            ->withAvg(['sessions as avg_score' => fn ($q) => $q->where('status', 'completed')], 'percentage')
            ->get();

        $weakTopics = UserWeakTopic::with('topic.subject')
            ->whereIn('user_id', $studentIds)
            ->select(
                'topic_id',
                DB::raw('AVG(accuracy_rate) as avg_accuracy'),
                DB::raw('COUNT(DISTINCT user_id) as student_count')
            )
            ->where('accuracy_rate', '<', 60)
            ->groupBy('topic_id')->orderBy('avg_accuracy')->take(8)->get();

        return view('teacher.classrooms.progress', compact(
            'classroom', 'students', 'weeklyTrend', 'examResults', 'weakTopics'
        ));
    }

    // ═══════════════════════════════════════════════════════════
    //  AI ТАЙЛАН (premium)
    // ═══════════════════════════════════════════════════════════

    public function aiReport(Classroom $classroom, AIReportService $ai)
    {
        $this->authorize('view', $classroom);
        $this->requirePremium();

        $report = $ai->classroomReport($classroom);

        if (isset($report['error'])) {
            return response()->json(['success' => false, 'message' => $report['error']]);
        }

        return response()->json(array_merge(['success' => true], $report));
    }

    // ═══════════════════════════════════════════════════════════
    //  Private
    // ═══════════════════════════════════════════════════════════

    private function acceptedStudentIds(Classroom $classroom)
    {
        try {
            return DB::table('classroom_students')
                ->where('classroom_id', $classroom->id)
                ->where('status', 'accepted')
                ->pluck('user_id');
        } catch (\Throwable $e) {
            return $classroom->students()->pluck('users.id');
        }
    }
}