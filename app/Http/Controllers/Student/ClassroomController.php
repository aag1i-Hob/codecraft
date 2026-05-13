<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Exam;
use App\Services\Student\StudentInboxService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Сурагчийн ангитай харьцах controller.
 *
 *   • /classrooms          — нэгдсэн ангиуд + ангийн шалгалтууд
 *   • /classrooms/join     — кодоор анги нэгдэх
 *
 * student/classrooms.blade.php дотор raw DB query бичсэн байсныг
 * controller рүү шилжүүлсэн.
 */
class ClassroomController extends Controller
{
    public function __construct(private readonly StudentInboxService $inbox) {}

    public function index()
    {
        $user = Auth::user();

        // Сурагчийн нэгдсэн ангиудыг ачаалах
        $classrooms = $user->classrooms()
            ->wherePivot('status', 'accepted')
            ->with('teacher:id,name')
            ->get();

        $classroomIds = $classrooms->pluck('id');

        // Тус ангиудын шалгалтуудыг бөөнөөр ачаалах + миний сесс
        $classroomExams = Exam::whereIn('classroom_id', $classroomIds)
            ->where('is_active', true)
            ->where(function ($q) {
                $q->where('is_draft', false)->orWhereNull('is_draft');
            })
            ->with([
                'subject:id,name_mn,color,icon',
                'sessions' => fn ($q) => $q->where('user_id', $user->id),
            ])
            ->latest()->get();

        // Шинэ урилгууд (notifications-аас)
        $pendingInvites = $this->inbox->pendingInvitations();

        // Deadline ойртсон шалгалтууд (24h дотор) — гол үед харагдах
        $upcomingExams = $classroomExams
            ->filter(function ($exam) use ($user) {
                if (!$exam->available_until) return false;
                if ($exam->available_until->isPast()) return false;
                if ($exam->available_until->diffInHours(now()) > 72) return false;
                // Шалгалт өгөөгүй эсэхийг шалгана
                return $exam->sessions->isEmpty();
            })
            ->sortBy('available_until')->values();

        return view('student.classrooms.index', compact(
            'classrooms', 'classroomExams', 'pendingInvites', 'upcomingExams'
        ));
    }

    /** Кодоор анги нэгдэх. */
    public function join(Request $request)
    {
        $request->validate(['code' => 'required|string|max:10']);

        $code = strtoupper(trim($request->code));
        $classroom = Classroom::where('code', $code)->where('is_active', true)->first();

        if (!$classroom) {
            return back()->with('join_error', 'Энэ код буруу эсвэл анги идэвхгүй байна.');
        }

        $user = Auth::user();

        // Аль хэдийн нэгдсэн эсэх
        $existing = DB::table('classroom_students')
            ->where('classroom_id', $classroom->id)
            ->where('user_id', $user->id)->first();

        if ($existing) {
            $msg = match ($existing->status) {
                'accepted' => 'Та энэ ангид аль хэдийн нэгдсэн байна.',
                'pending'  => 'Таны хүсэлт хүлээгдэж байна.',
                default    => 'Энэ ангид нэгдэх боломжгүй.',
            };
            return back()->with($existing->status === 'accepted' ? 'join_error' : 'join_success', $msg);
        }

        try {
            // pending status-аар нэмнэ — багш зөвшөөрсний дараа л accepted болно
            DB::table('classroom_students')->insert([
                'classroom_id' => $classroom->id,
                'user_id'      => $user->id,
                'status'       => 'pending',
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);

            // Багш руу notification (хүсэлт ирлээ)
            DB::table('notifications')->insert([
                'id'              => \Illuminate\Support\Str::uuid(),
                'type'            => 'classroom_join_request',
                'notifiable_type' => 'App\\Models\\User',
                'notifiable_id'   => $classroom->teacher_id,
                'data'            => json_encode([
                    'classroom_id'   => $classroom->id,
                    'classroom_name' => $classroom->name,
                    'student_name'   => $user->name,
                    'student_id'     => $user->id,
                    'message'        => $user->name . ' "' . $classroom->name . '" ангид нэгдэх хүсэлт илгээсэн.',
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return back()->with('join_success', "\"{$classroom->name}\" ангид нэгдэх хүсэлт илгээгдлээ! Багш зөвшөөрснөөр нэгдэнэ.");
        } catch (\Throwable $e) {
            return back()->with('join_error', 'Алдаа гарлаа: ' . $e->getMessage());
        }
    }
}
