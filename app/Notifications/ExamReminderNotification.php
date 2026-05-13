<?php

namespace App\Notifications;

use App\Models\Exam;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Шалгалтын deadline ойртсон үед автоматаар илгээх reminder.
 *
 * Scheduled command (app/Console/Commands/SendExamReminders.php)-аас
 * 24 цаг үлдсэн үед дуудна.
 */
class ExamReminderNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Exam $exam,
        public readonly int $hoursLeft = 24
    ) {}

    public function via($notifiable): array
    {
        $prefs    = $notifiable->notification_preferences ?? [];
        $channels = ['database'];
        if (($prefs['email_reminders'] ?? true) === true && $notifiable->email) {
            $channels[] = 'mail';
        }
        return $channels;
    }

    public function toArray($notifiable): array
    {
        return [
            'type'        => 'exam_reminder',
            'exam_id'     => $this->exam->id,
            'exam_title'  => $this->exam->title_mn ?? $this->exam->title,
            'hours_left'  => $this->hoursLeft,
            'message'     => "{$this->hoursLeft} цаг үлдлээ: "
                             . ($this->exam->title_mn ?? $this->exam->title),
            'url'         => "/exams/{$this->exam->id}",
            'due_at'      => $this->exam->available_until?->toIso8601String(),
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("⏰ Шалгалтын хугацаа ойртож байна")
            ->greeting("Сайн байна уу, {$notifiable->name}!")
            ->line("Та шалгалт өгөөгүй байна:")
            ->line("📋 " . ($this->exam->title_mn ?? $this->exam->title))
            ->line("⏰ Үлдсэн хугацаа: {$this->hoursLeft} цаг")
            ->action('Одоо шалгалт өгөх', url("/exams/{$this->exam->id}"))
            ->line('Чухал! Хугацаа дуусахаас өмнө шалгалтаа өгнө үү.');
    }
}
