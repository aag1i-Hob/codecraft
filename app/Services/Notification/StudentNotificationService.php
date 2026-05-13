<?php

namespace App\Services\Notification;

use App\Models\Classroom;
use App\Models\Exam;
use App\Models\TeacherAnnouncement;
use App\Models\User;
use App\Notifications\ClassroomExamNotification;
use App\Notifications\ExamReminderNotification;
use App\Notifications\TeacherAnnouncementNotification;
use Illuminate\Support\Facades\Notification;

/**
 * Сурагч руу илгээх мэдэгдлүүдийг нэгтгэсэн service.
 *
 * Өмнө нь TeacherController-д DB::table('notifications')->insert() -ээр
 * directly бичсэн байсныг Laravel Notification framework-ээр буюу
 * Notification class-ууд дамжуулж явуулна.
 *
 * Энэ нь:
 *   • Email + in-app хосолсон илгээлт
 *   • User preferences-ийг хүндэтгэх
 *   • Queue-аар async илгээх (Queueable trait)
 *   • Read receipt автомат
 */
class StudentNotificationService
{
    /** Ангид шинэ шалгалт нэмэгдсэн үед. */
    public function classroomExamCreated(Exam $exam, Classroom $classroom): int
    {
        $students = $this->acceptedStudents($classroom);
        if ($students->isEmpty()) return 0;

        Notification::send($students, new ClassroomExamNotification($exam, $classroom));
        return $students->count();
    }

    /** Шалгалтын deadline ойртсон үед — scheduled command-аас дуудна. */
    public function examReminder(Exam $exam, int $hoursLeft = 24): int
    {
        if (!$exam->classroom_id) return 0;

        $classroom = Classroom::find($exam->classroom_id);
        if (!$classroom) return 0;

        // Тус шалгалт өгөөгүй сурагч нарт зөвхөн илгээнэ
        $students = $this->acceptedStudents($classroom)
            ->whereDoesntHave('examSessions', fn ($q) =>
                $q->where('exam_id', $exam->id)->where('status', 'completed'));

        if ($students->isEmpty()) return 0;

        Notification::send($students, new ExamReminderNotification($exam, $hoursLeft));
        return $students->count();
    }

    /** Багшийн зарлал илгээх. */
    public function announce(TeacherAnnouncement $announcement): int
    {
        $students = $announcement->classroom_id
            ? $this->acceptedStudents($announcement->classroom)
            : $this->allTeacherStudents($announcement->teacher_id);

        if ($students->isEmpty()) return 0;

        Notification::send($students, new TeacherAnnouncementNotification($announcement));

        // Email явсан флаг
        $announcement->update(['email_sent' => true]);

        return $students->count();
    }

    private function acceptedStudents(Classroom $classroom)
    {
        try {
            return $classroom->students()->wherePivot('status', 'accepted')->get();
        } catch (\Throwable $e) {
            return $classroom->students()->get();
        }
    }

    private function allTeacherStudents(int $teacherId)
    {
        $classroomIds = Classroom::where('teacher_id', $teacherId)->pluck('id');
        return User::whereHas('classrooms', fn ($q) =>
            $q->whereIn('classrooms.id', $classroomIds)
              ->wherePivot('status', 'accepted')
        )->get();
    }
}
