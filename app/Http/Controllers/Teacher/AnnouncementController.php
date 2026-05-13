<?php

namespace App\Http\Controllers\Teacher;

use App\Models\Classroom;
use App\Models\TeacherAnnouncement;
use App\Services\Notification\StudentNotificationService;
use Illuminate\Http\Request;

/**
 * Багшийн зарлал.
 *
 * Анги тус бүрд (эсвэл бүх анги дээр) зарлал нийтэлж, сурагч руу
 * автоматаар notification явуулна.
 */
class AnnouncementController extends BaseTeacherController
{
    public function index()
    {
        $announcements = TeacherAnnouncement::where('teacher_id', $this->uid())
            ->with('classroom')
            ->withCount('readers')
            ->latest()->paginate(20);

        $classrooms = Classroom::where('teacher_id', $this->uid())->orderBy('name')->get();

        return view('teacher.classrooms.announcements-index', compact('announcements', 'classrooms'));
    }

    public function store(Request $request, StudentNotificationService $notifier)
    {
        $request->validate([
            'title'        => 'required|string|max:200',
            'body'         => 'required|string|max:5000',
            'priority'     => 'required|in:low,normal,high,urgent',
            'classroom_id' => 'nullable|exists:classrooms,id',
            'expires_at'   => 'nullable|date|after:now',
        ]);

        // Багш зөвхөн өөрийн ангид зарлал нийтэлнэ
        if ($request->classroom_id) {
            $owns = Classroom::where('id', $request->classroom_id)
                ->where('teacher_id', $this->uid())->exists();
            abort_unless($owns, 403);
        }

        $announcement = TeacherAnnouncement::create([
            'teacher_id'   => $this->uid(),
            'classroom_id' => $request->classroom_id,
            'title'        => $request->title,
            'body'         => $request->body,
            'priority'     => $request->priority,
            'expires_at'   => $request->expires_at,
        ]);

        $count = $notifier->announce($announcement);

        return back()->with('success', "Зарлал нийтлэгдэж, {$count} сурагч руу мэдэгдэл явуулагдлаа.");
    }

    public function destroy(TeacherAnnouncement $announcement)
    {
        abort_unless($announcement->teacher_id === $this->uid(), 403);
        $announcement->delete();
        return back()->with('success', 'Зарлал устгагдлаа.');
    }
}
