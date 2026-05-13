<?php

namespace App\Console\Commands;

use App\Models\Exam;
use App\Services\Notification\StudentNotificationService;
use Illuminate\Console\Command;

/**
 * Шалгалтын deadline ойртсон үед сурагч руу автомат сануулга.
 *
 * Хэрэглэх:
 *   php artisan teacher:send-exam-reminders
 *
 * Scheduler-т нэмэх (app/Console/Kernel.php):
 *   $schedule->command('teacher:send-exam-reminders')->hourly();
 *
 * Логик:
 *   • available_until багана 24±1 цагт ойртсон бүх шалгалт
 *   • classroom-той бөгөөд is_draft биш, идэвхтэй
 *   • Тус шалгалт өгөөгүй сурагч руу мэдэгдэл (Service-д шалгана)
 */
class SendExamReminders extends Command
{
    protected $signature = 'teacher:send-exam-reminders {--hours=24 : Үлдсэн цагийн хязгаар}';

    protected $description = 'Шалгалтын deadline ойртсон үед сурагч руу автоматаар сануулга илгээнэ';

    public function handle(StudentNotificationService $notifier): int
    {
        $hours = (int) $this->option('hours');
        $window = [
            now()->addHours($hours - 1),
            now()->addHours($hours + 1),
        ];

        $exams = Exam::whereNotNull('classroom_id')
            ->where('is_active', true)
            ->where('is_draft', false)
            ->whereBetween('available_until', $window)
            ->get();

        $this->info("Found {$exams->count()} exam(s) with deadlines in ~{$hours}h.");

        $total = 0;
        foreach ($exams as $exam) {
            $count = $notifier->examReminder($exam, $hours);
            $total += $count;
            if ($count > 0) {
                $this->line("• {$exam->title_mn}: {$count} reminder(s) sent");
            }
        }

        $this->info("Done. Sent {$total} reminder(s).");
        return self::SUCCESS;
    }
}
