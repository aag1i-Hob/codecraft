<?php

namespace App\Http\Controllers\Teacher;

use App\Models\Classroom;
use App\Models\ClassroomAttendance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Ангийн ирц бүртгэл.
 *
 *   • Багш өдөр сонгож, тус ангид нийт сурагчдын ирцийг тэмдэглэнэ
 *   • Statistic-аар сурагч бүрийн "Ирц %" харуулна
 */
class AttendanceController extends BaseTeacherController
{
    /** Тус ангийн нийт ирц + өнөөдрийн төлөв. */
    public function index(Classroom $classroom, Request $request)
    {
        $this->authorize('manageStudents', $classroom);

        $date = $request->date ? \Carbon\Carbon::parse($request->date)->toDateString() : today()->toDateString();

        $students = $classroom->students()->wherePivot('status', 'accepted')
            ->orderBy('name')->get();

        $marks = ClassroomAttendance::where('classroom_id', $classroom->id)
            ->whereDate('date', $date)
            ->pluck('status', 'user_id');

        // Сурагч бүрийн ирц % (overall)
        $attendanceStats = ClassroomAttendance::where('classroom_id', $classroom->id)
            ->select(
                'user_id',
                DB::raw('COUNT(*) as total'),
                DB::raw("SUM(CASE WHEN status='present' THEN 1 ELSE 0 END) as present"),
                DB::raw("SUM(CASE WHEN status='absent'  THEN 1 ELSE 0 END) as absent"),
                DB::raw("SUM(CASE WHEN status='late'    THEN 1 ELSE 0 END) as late")
            )
            ->groupBy('user_id')
            ->get()->keyBy('user_id');

        // Сүүлийн 14 өдрийн ирцийн trend
        $recentDays = ClassroomAttendance::where('classroom_id', $classroom->id)
            ->where('date', '>=', now()->subDays(14)->toDateString())
            ->select(
                'date',
                DB::raw("SUM(CASE WHEN status='present' THEN 1 ELSE 0 END) as present"),
                DB::raw("SUM(CASE WHEN status='absent'  THEN 1 ELSE 0 END) as absent"),
                DB::raw("SUM(CASE WHEN status='late'    THEN 1 ELSE 0 END) as late")
            )
            ->groupBy('date')->orderBy('date')->get();

        return view('teacher.classrooms.attendance', compact(
            'classroom', 'date', 'students', 'marks', 'attendanceStats', 'recentDays'
        ));
    }

    /** Тухайн өдрийн ирцийг batch-аар хадгална. */
    public function store(Request $request, Classroom $classroom)
    {
        $this->authorize('manageStudents', $classroom);

        $request->validate([
            'date'                => 'required|date',
            'marks'               => 'required|array',
            'marks.*.status'      => 'required|in:present,absent,late,excused',
            'marks.*.note'        => 'nullable|string|max:255',
        ]);

        $date = \Carbon\Carbon::parse($request->date)->toDateString();

        DB::transaction(function () use ($request, $classroom, $date) {
            foreach ($request->marks as $userId => $mark) {
                // Verify ownership of student
                $belongs = $classroom->students()->where('user_id', $userId)
                    ->wherePivot('status', 'accepted')->exists();
                if (!$belongs) continue;

                ClassroomAttendance::updateOrCreate(
                    [
                        'classroom_id' => $classroom->id,
                        'user_id'      => $userId,
                        'date'         => $date,
                    ],
                    [
                        'status'    => $mark['status'],
                        'note'      => $mark['note'] ?? null,
                        'marked_by' => $this->uid(),
                    ]
                );
            }
        });

        return back()->with('success', count($request->marks) . ' сурагчийн ирц хадгалагдлаа.');
    }
}
