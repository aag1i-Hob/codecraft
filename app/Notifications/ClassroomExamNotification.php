<?php

namespace App\Notifications;

use App\Models\Classroom;
use App\Models\Exam;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Багш ангид шинэ шалгалт нэмсэн үед.
 *
 * Хэрэглэгчийн notification preferences-аас хамаарч in-app болон email
 * channel-уудыг сонгоно.
 */
class ClassroomExamNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Exam $exam,
        public readonly Classroom $classroom
    ) {}

    public function via($notifiable): array
    {
        $prefs    = $notifiable->notification_preferences ?? [];
        $channels = ['database'];
        if (($prefs['email'] ?? true) === true && $notifiable->email) {
            $channels[] = 'mail';
        }
        return $channels;
    }

    public function toArray($notifiable): array
    {
        return [
            'type'           => 'classroom_exam',
            'exam_id'        => $this->exam->id,
            'exam_title'     => $this->exam->title_mn ?? $this->exam->title,
            'classroom_id'   => $this->classroom->id,
            'classroom_name' => $this->classroom->name,
            'teacher_name'   => $this->classroom->teacher->name ?? '',
            'message'        => "\"{$this->classroom->name}\" ангид шинэ шалгалт: "
                                . ($this->exam->title_mn ?? $this->exam->title),
            'url'            => "/exams/{$this->exam->id}",
            'due_at'         => $this->exam->available_until?->toIso8601String(),
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Шинэ шалгалт: " . ($this->exam->title_mn ?? $this->exam->title))
            ->greeting("Сайн байна уу, {$notifiable->name}!")
            ->line("\"{$this->classroom->name}\" ангид шинэ шалгалт нэмэгдлээ.")
            ->line("📋 " . ($this->exam->title_mn ?? $this->exam->title))
            ->line("⏱ Хугацаа: {$this->exam->duration_minutes} минут")
            ->line("❓ Асуултын тоо: {$this->exam->total_questions}")
            ->action('Шалгалтыг харах', url("/exams/{$this->exam->id}"))
            ->line('Амжилт хүсье!');
    }
}
